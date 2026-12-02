# Checklist de veículos via WhatsApp — Esplendor

Primeira função do projeto: o vistoriador faz o checklist de entrega/devolução pelo WhatsApp e tudo cai no Laravel.

## Como funciona

```
Vistoriador → "ABC1D23"
Bot         → [Entrega] [Devolução]
Vistoriador → toca em Entrega
Bot         → mensagem com botão "Abrir checklist" (WhatsApp Flow)
Vistoriador → preenche: km/horímetro/combustível → itens → avarias → fotos (só câmera) → observações → Enviar
Bot         → "✅ Checklist registrado — protocolo #123" + itens com problema
Laravel     → grava respostas, avarias e baixa as fotos para o storage
```

- **Um Flow por modelo de checklist**, gerado a partir do banco. Hoje são 3 modelos, tirados dos PDFs:
  - `acessorios`: carro, caminhonete, ônibus/micro-ônibus (os três formulários são iguais). 10 itens com opções próprias + combustível.
  - `caminhao_pipa`: 35 itens (21 internos, 14 externos), Conforme / Não conforme / Não se aplica.
  - `caminhao_munk`: 33 itens + horímetro. O item 34 do papel repetia o item 1 e foi removido.
- **Conformidade por exceção**: nas telas de pipa e munck o vistoriador marca só o que está NÃO conforme ou NÃO se aplica. O resto é gravado como conforme. Isso troca ~105 toques por meia dúzia.
- **Fotos dentro do Flow, só pela câmera** (`photo-source: camera`): isso impede o envio de foto antiga da galeria. Entre 4 e 6 fotos do veículo e até 4 de avarias (a Meta limita a 10 por resposta).
- **Horário sempre do servidor**: `concluido_em` é o recebimento do webhook, não o que o celular diz.
- **Sem estado de conversa**: o id do veículo vai no id do botão e o checklist vai no `flow_token`.
- **Idempotente**: cada mensagem recebida é registrada em `whatsapp_mensagens`; webhook repetido é ignorado.

## Instalação no seu projeto

1. Copie as pastas `app/`, `config/`, `database/` e `tests/` para o projeto.
2. Rotas: `routes/api.php`, `routes/web.php` e `routes/console.php` vêm completos no pacote.
3. `.env`:
   ```
   WHATSAPP_GRAPH_VERSION=v24.0
   WHATSAPP_TOKEN=            # token permanente de usuário do sistema
   WHATSAPP_PHONE_NUMBER_ID=
   WHATSAPP_WABA_ID=
   WHATSAPP_APP_SECRET=
   WHATSAPP_VERIFY_TOKEN=     # qualquer string; a mesma do painel do webhook
   WHATSAPP_TESTE_NUMERO=5598XXXXXXXXX
   QUEUE_CONNECTION=database  # ou redis; o webhook depende da fila
   ```
4. Banco:
   ```
   php artisan migrate
   php artisan db:seed --class=EmpresasSeeder
   php artisan db:seed --class=ChecklistModelosSeeder
   php artisan db:seed --class=DemoChecklistSeeder   # veículos TST1A11..TST1A44 e você como vistoriador
   ```
5. Flows:
   ```
   php artisan checklist:flow acessorios --arquivo=storage/app/flow_acessorios.json  # só gera, para olhar no Flow Builder
   php artisan checklist:flow acessorios       # cria o rascunho na Meta e valida
   php artisan checklist:flow caminhao_pipa
   php artisan checklist:flow caminhao_munk
   ```
   Em rascunho, o Flow só abre para números de teste do app. Quando estiver bom: `--publicar`. O modo (rascunho ou publicado) é decidido por modelo, pelo `whatsapp_flow_status`; não há chave no `.env`.
   Se a Meta recusar o JSON, o modelo fica `INVALIDO` e o bot avisa que o formulário não está configurado.
   Flow publicado não pode ser editado; se mudar um item no banco, rode o comando de novo e ele cria um Flow novo.
6. Webhook no painel da Meta: `https://SEU_DOMINIO/api/whatsapp/webhook`, assinando o campo `messages`.
7. Fila rodando: `php artisan queue:work` (supervisor em produção) e `schedule:run` no cron.
8. Teste: `php artisan test --filter=FlowChecklistTest`.

## Tabelas

| Tabela | O que guarda |
|---|---|
| `empresas` | Esplendor Transportes, Esplendor Transportes e Locação, RR Maraguas |
| `clientes`, `contratos`, `contrato_veiculo` | contrato ativo do veículo aparece no cabeçalho do checklist |
| `veiculos` | placa, tipo, modelo, grupo e qual modelo de checklist usa |
| `vistoriadores` | quem pode abrir checklist; o número do WhatsApp é a identidade |
| `checklist_modelos`, `checklist_secoes`, `checklist_itens` | o formulário (itens, opções, o que pedir) |
| `checklists` | cada vistoria: tipo, km, horímetro, combustível, obs., horários, resposta bruta |
| `checklist_respostas` | uma linha por item, com flag `nao_conforme` |
| `checklist_avarias` | área (frente, traseira, laterais, teto, interior) × tipo (A, P, Q, R, T) |
| `checklist_fotos` | id da mídia na Meta e caminho no storage depois de baixada |
| `whatsapp_mensagens` | log das mensagens recebidas e controle de duplicidade |

## O que validar antes de produção

- Gerar os 3 Flows e abrir no Flow Builder/preview: os limites de texto dos componentes já são cortados no código, mas a validação final é da Meta (o comando mostra os erros).
- Fotos: conferir no primeiro teste real que `fotos_veiculo` chega no webhook com `id` de mídia e que o job baixa.
- Custo: desde out/2026 cada mensagem enviada pela empresa é cobrada. Este fluxo envia 3 por checklist (botões, Flow, resumo).

## Exemplos

`exemplos-flow/` tem os 3 Flow JSON gerados a partir dos seeders, para abrir no Flow Builder e ver as telas. Os ids dos itens neles são de exemplo; para uso real gere com `php artisan checklist:flow`.

## Situação do veículo (entrega x devolução)

A situação vem do último checklist **concluído** do veículo:
- última vistoria foi **entrega** → veículo **com cliente** → o bot só oferece **devolução**;
- sem histórico ou última foi **devolução** → **disponível** → só oferece **entrega**.

É conferida três vezes: ao mostrar o botão, ao abrir o formulário (botão antigo) e ao receber o envio, com o veículo travado na transação (dois vistoriadores ao mesmo tempo). Um envio em conflito fica com status `recusado`, e o que foi preenchido fica em `resposta_bruta`.
Se uma devolução aconteceu sem checklist, o sistema continua mostrando o veículo como "com cliente". Para corrigir, basta registrar a devolução.

## Fotos opcionais

Desde a migration `2026_11_30_000001`, o padrão é `fotos_min = 0` em todos os modelos. Para exigir fotos em um modelo, ajuste `fotos_min` e gere o Flow de novo.

## Usuários e perfis (dez/2026)

| Perfil | Onde usa | Tabela |
|---|---|---|
| Vistoriador | WhatsApp: checklists de entrega/devolução | `colaboradores` (perfis contém `vistoriador`) |
| Motorista | WhatsApp: controle de quilometragem | `colaboradores` (perfis contém `motorista`) |
| Administrador | Painel web: cadastros, aderência, relatórios | `users` (`perfil = administrador`) |

A tabela `vistoriadores` virou `colaboradores`. Uma pessoa pode ter os dois perfis; ao mandar a placa, ela escolhe entre [Checklist] e [Quilometragem]. O motorista tem uma rota/contrato padrão (`colaboradores.contrato_id`), que vai para as partidas.

## Controle de quilometragem (motorista)

```
Motorista → "RRF0F70"
Bot       → lista: Entrada / Rota interna / Saída / Rota turno / Outro
Motorista → Entrada
Bot       → "Digite o KM inicial" + [Usar 456.198]   (último km do veículo)
Motorista → toca ou digita
Bot       → 🟢 Partida aberta #31 · 04:41
...
Motorista → "456238"
Bot       → ✅ Partida encerrada · 40 km · 04:41 às 06:52
```

- Uma linha do papel = uma `partida`. Horários do servidor.
- Validações: o km inicial não pode ser menor que o último do veículo; o km final precisa ser maior que o inicial e ter no máximo 800 km de diferença. Um salto maior que 30 km desde o último registro gera um alerta na partida.
- Não deixa abrir duas partidas ao mesmo tempo, nem usar um veículo com partida aberta de outro motorista.
- `tipos_servico.turno` diz onde a partida conta na aderência: Entrada → manhã, Saída → tarde.

## Aderência (administrador)

- `contrato_programacoes`: partidas programadas por contrato e turno (fixas). O `OperacaoSeeder` carrega os números da planilha de 19/11.
- Realizadas = partidas abertas ou fechadas no dia, no turno, por contrato, preenchidas automaticamente. O administrador pode ajustar e depois **confirma** o turno. Turno confirmado não muda mais sozinho.
- Contrato sem programação mostra "—" em vez de `#DIV/0!`.
- O relatório também traz a frota: veículos ativos, alocados em contratos e em operação no dia.
- Terminal: `php artisan operacao:aderencia 2026-11-19`.

## Dez/2026: itens dos caminhões e aderência pelo WhatsApp

- **Pipa e munck:** cada item é um grupo Conforme / Não conforme / Não se aplica, começa vazio e é obrigatório (campo `c_ID`). Respostas de Flows antigos (`nc_`/`na_`) continuam sendo aceitas.
- **Perfil Administrador** em Colaboradores: quem tem esse perfil manda `hoje` (ou `aderencia`, `prod`, `ontem`, `19/11`) e recebe a aderência do dia com os dois turnos, a situação de cada contrato e a frota. Datas futuras são recusadas.
