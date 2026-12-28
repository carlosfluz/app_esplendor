# CLAUDE.md: app_esplendor (Automação Esplendor)

Consolidado em 27/12/2026 a partir da documentação e das anotações do projeto, sem leitura do código.
Se este arquivo divergir do código ou das migrations, o código prevalece: corrija aqui.
Itens marcados com **[confirmar]** não estão registrados com certeza.

## Objetivo

Automatizar processos hoje feitos em papel ou planilha Excel na Esplendor Transportes, usando o WhatsApp como interface de campo e um painel web para a administração.

Módulos:

1. **Checklist de veículos** (vistoriadores, WhatsApp): entrega e devolução.
2. **Controle de quilometragem** (motoristas, WhatsApp): partidas com km inicial e final.
3. **Aderência diária por contrato** (administradores, painel web e WhatsApp): partidas programadas x realizadas.

### Limites de escopo

- Entram: processos manuais ou em planilha.
- Não entram: substituir serviços de terceiros já ativos na empresa (telemetria, GPS, ferramentas que dependem de APIs de terceiros).
- Estão previstas até 4 automações adicionais a cada 6 meses, além de checklist e quilometragem. IA nos processos gerenciais está incluída, fora dessa cota.

## Stack

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 12, PHP 8.2 **[confirmar no `composer.json`]** |
| Banco | MySQL **[confirmar]** |
| Painel web | Filament v5, em `app.esplendortransportes.com.br/admin` |
| Mensageria | WhatsApp Cloud API (Graph `v24.0`) e WhatsApp Flows |
| Fila | `QUEUE_CONNECTION=database` (Redis é alternativa) |
| Hospedagem | HostGator (cPanel) |
| Versionamento | GitHub |

## Arquitetura

```
WhatsApp (vistoriador / motorista / administrador)
   │
   ▼
Meta Cloud API ──► POST /api/whatsapp/webhook
                      │  registra em whatsapp_mensagens (descarta duplicadas)
                      ▼
                    Fila ──► processa checklist, partida ou consulta de aderência
                      │  ├─► baixa as fotos da Meta para o storage
                      │  └─► responde pelo WhatsApp
                      ▼
                    Banco ◄── Painel Filament (/admin)
```

Princípios a preservar:

- **O webhook depende da fila.** Sem worker rodando, nada é processado.
- **Idempotência**: toda mensagem recebida é registrada; webhook repetido é ignorado.
- **Horário sempre do servidor**, nunca o do celular.
- **Checklist sem estado de conversa**: o id do veículo vai no id do botão e o do checklist no `flow_token`.
- **Identidade pelo número do WhatsApp**, cadastrado em `colaboradores`.
- **Formulários gerados do banco**: um Flow por modelo de checklist. Não edite o JSON à mão; altere os itens no banco e gere de novo.

## Perfis de acesso

| Perfil | Onde usa | Onde é cadastrado |
|---|---|---|
| Vistoriador | WhatsApp: checklists | `colaboradores` (`perfis` contém `vistoriador`) |
| Motorista | WhatsApp: quilometragem | `colaboradores` (`perfis` contém `motorista`) |
| Administrador (painel) | Cadastros, aderência, relatórios | `users` (`perfil = administrador`) |
| Administrador (WhatsApp) | Consulta de aderência | `colaboradores` com perfil Administrador |

Uma pessoa pode ser vistoriador e motorista. Nesse caso, ao mandar a placa, escolhe entre [Checklist] e [Quilometragem].

## Regras de negócio

### Checklist

Fluxo: placa → botão Entrega ou Devolução → "Abrir checklist" (Flow) → km/horímetro/combustível, itens, avarias, fotos, observações → protocolo e lista de itens com problema.

| Modelo | Veículos | Itens |
|---|---|---|
| `acessorios` | carro, caminhonete, ônibus/micro-ônibus | 10 itens com opções próprias + combustível |
| `caminhao_pipa` | caminhão-pipa | 35 (21 internos, 14 externos) |
| `caminhao_munk` | caminhão munck | 33 + horímetro |

- **Pipa e munck**: cada item é um grupo Conforme / Não conforme / Não se aplica, começa vazio e é obrigatório (campo `c_ID`). Mantenha a compatibilidade com respostas de Flows antigos (`nc_` / `na_`).
- **Fotos**: só pela câmera (`photo-source: camera`), sem galeria. Opcionais por padrão (`fotos_min = 0`). Para exigir, ajuste `fotos_min` no modelo e gere o Flow de novo. A Meta limita a 10 por resposta.
- **Avarias**: área (frente, traseira, laterais, teto, interior) × tipo (A, P, Q, R, T).
- **Conclusão**: `concluido_em` é o momento em que o webhook foi recebido.

**Situação do veículo**, definida pelo último checklist concluído:

- Última foi entrega → "com cliente" → só oferece devolução.
- Sem histórico ou última foi devolução → "disponível" → só oferece entrega.
- É conferida três vezes: ao mostrar o botão, ao abrir o formulário e ao receber o envio, com o veículo travado na transação.
- Envio em conflito fica com status `recusado`, e os dados preenchidos ficam em `resposta_bruta`.
- Se houve devolução sem checklist, a correção é registrar a devolução.

### Quilometragem (partidas)

Fluxo: placa → tipo de serviço → km inicial (com botão para usar o último km do veículo) → partida aberta → km final → partida encerrada.

- Uma linha do controle em papel equivale a uma `partida`.
- Tipos: Entrada inicial, Rota Entrada, Rota interna, Rota almoço, Rota Extra Externa, Saída, Encerramento.
- Km inicial não pode ser menor que o último km do veículo.
- Km final deve ser maior que o inicial, com diferença máxima de 800 km.
- Salto maior que 30 km desde o último registro gera alerta na partida, mas não bloqueia.
- O motorista não pode ter duas partidas abertas, nem usar veículo com partida aberta por outro motorista.
- A rota/contrato padrão do motorista (`colaboradores.contrato_id`) é copiada para as partidas.

### Aderência

- **Programadas**: fixas por contrato e turno, em `contrato_programacoes`.
- **Realizadas**: partidas abertas ou fechadas no dia, por turno e contrato, preenchidas automaticamente.
- `tipos_servico.turno` define onde a partida conta: Rota Entrada → manhã, Saída → tarde.
- O administrador pode ajustar e depois confirma o turno. **Turno confirmado não muda mais sozinho.**
- Contrato sem programação mostra "—", nunca erro de divisão por zero.
- O relatório inclui a frota: ativos, alocados em contratos e em operação no dia.
- Pelo WhatsApp, o administrador manda `hoje`, `aderencia`, `prod`, `ontem` ou uma data (`19/11`). Datas futuras são recusadas.

## Banco de dados

| Tabela | Conteúdo |
|---|---|
| `empresas` | Esplendor Transportes, Esplendor Transportes e Locação, RR Maraguas |
| `clientes`, `contratos`, `contrato_veiculo` | Contrato ativo do veículo aparece no cabeçalho do checklist |
| `veiculos` | Placa, tipo, modelo, grupo e modelo de checklist usado |
| `colaboradores` | Pessoas que usam o WhatsApp, com `perfis` e `contrato_id` padrão (antiga `vistoriadores`) |
| `users` | Acesso ao painel web |
| `checklist_modelos`, `checklist_secoes`, `checklist_itens` | Definição dos formulários; o modelo guarda `fotos_min` e `whatsapp_flow_status` |
| `checklists` | Cada vistoria: tipo, km, horímetro, combustível, observações, horários, status, `resposta_bruta` |
| `checklist_respostas` | Uma linha por item, com flag `nao_conforme` |
| `checklist_avarias` | Área × tipo |
| `checklist_fotos` | Id da mídia na Meta e caminho no storage |
| `whatsapp_mensagens` | Log de mensagens recebidas e controle de duplicidade |
| `partidas` | Viagens dos motoristas: km, horários, alertas **[confirmar nome]** |
| `tipos_servico` | Tipos de partida e `turno` para a aderência |
| `contrato_programacoes` | Partidas programadas por contrato e turno |

O armazenamento da confirmação de turno não está documentado: consulte as migrations.

Seeders: `EmpresasSeeder`, `ChecklistModelosSeeder`, `OperacaoSeeder` (programação da planilha de 19/11) e `DemoChecklistSeeder` (veículos TST1A11 a TST1A44; **só para teste**).

## Configuração

Variáveis do `.env`. Nunca coloque valores reais neste arquivo nem no Git:

```
WHATSAPP_GRAPH_VERSION
WHATSAPP_TOKEN
WHATSAPP_PHONE_NUMBER_ID
WHATSAPP_WABA_ID
WHATSAPP_APP_SECRET
WHATSAPP_VERIFY_TOKEN
WHATSAPP_TESTE_NUMERO
QUEUE_CONNECTION
```

Webhook na Meta: `https://SEU_DOMINIO/api/whatsapp/webhook`, assinando o campo `messages`.

## Comandos

```bash
php artisan migrate
php artisan db:seed --class=NomeDoSeeder

# Flows: acessorios | caminhao_pipa | caminhao_munk
php artisan checklist:flow acessorios --arquivo=storage/app/flow_acessorios.json  # só gera o JSON
php artisan checklist:flow acessorios                                             # cria rascunho na Meta e valida
php artisan checklist:flow acessorios --publicar

php artisan operacao:aderencia 2026-11-19
php artisan queue:work
php artisan schedule:run          # executado pelo cron
php artisan test --filter=FlowChecklistTest
```

- Flow em rascunho só abre para números de teste do app.
- Flow publicado não pode ser editado: mudou um item, rode o comando e ele cria um Flow novo.
- Se a Meta recusar o JSON, o modelo fica `INVALIDO` e o bot avisa que o formulário não está configurado.
- Rascunho ou publicado é decidido por modelo (`whatsapp_flow_status`), não pelo `.env`.

## Decisões tomadas

| Decisão | Motivo ou observação |
|---|---|
| WhatsApp Flow no lugar de perguntas uma a uma | Formulário completo em uma única etapa |
| Fotos só pela câmera | Impede o envio de foto antiga da galeria |
| Fotos opcionais por padrão | Substitui a exigência inicial de 4 a 6 fotos |
| Resposta obrigatória item a item em pipa e munck | **Substitui** a "conformidade por exceção" (marcar só os problemas); não volte ao modelo antigo |
| Item 34 do munck removido | Repetia o item 1 do formulário em papel |
| Um só modelo para carro, caminhonete e ônibus | Os três formulários em papel são iguais |
| `vistoriadores` virou `colaboradores` | Permite mais de um perfil por pessoa |
| Filament v5 no painel | Escolhido para os administradores |
| Programação fixa e realizado confirmado pelo administrador | Preenchimento automático com validação humana |
| Não substituir telemetria, GPS e similares | Limite de escopo |

## Situação atual (dez/2026)

O app está começando a entrar em teste na empresa, primeiro com os motoristas no controle de partidas.

## Pendências

A documentação não registra a conclusão destes itens. Marque os que já foram feitos.

**Antes de produção**

- [ ] Gerar os 3 Flows e validar no Flow Builder.
- [ ] Confirmar, em teste real, que `fotos_veiculo` chega com id de mídia e que o job baixa as fotos.
- [ ] Publicar os Flows.
- [ ] Definir como a fila e o `schedule:run` rodam na HostGator. A documentação sugere supervisor, que normalmente não existe em hospedagem compartilhada. Alternativa a avaliar: cron com `queue:work --stop-when-empty`.
- [ ] Garantir que os dados de `DemoChecklistSeeder` não estejam em produção.
- [ ] Acompanhar o custo das mensagens: o checklist envia 3 (botões, Flow e resumo).

**Produto**

- [ ] Concluir o teste com motoristas e depois liberar o checklist aos vistoriadores **[confirmar ordem]**.
- [ ] Fazer o diagnóstico completo dos processos manuais e em planilha.
- [ ] Escolher as próximas automações.
- [ ] Definir o uso de IA nos processos gerenciais.
- [ ] Verificar a viabilidade da leitura de tacógrafos Continental VDO BVDR. Demanda nova, sem decisão.

## Orientações para o Claude

- Escreva código de domínio, mensagens e documentação em português, seguindo os nomes já usados.
- Não altere as validações de km, a trava de situação do veículo ou a regra de turno confirmado sem pedido explícito.
- Mudou item, seção ou `fotos_min`? Avise que o Flow precisa ser gerado e publicado de novo.
- Crie migrations novas; não edite as que já foram executadas.
- Nunca grave tokens, senhas ou números de telefone reais em código, testes, seeders ou documentação.
