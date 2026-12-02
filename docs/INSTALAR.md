# Como instalar este pacote

O pacote tem **todos** os arquivos do sistema, prontos. Não é preciso editar nada à mão.
Ele substitui o que você já copiou antes (checklist, quilometragem, aderência e painel).

## 1. Backup (2 minutos)

No terminal do servidor:

```bash
cd ~
cp -r app_esplendor app_esplendor_backup_$(date +%Y%m%d)
cd app_esplendor
php artisan db:show   # só para confirmar o nome do banco
```

E faça um backup do banco pelo cPanel → **Backup** (ou phpMyAdmin → Exportar).

## 2. Apague os arquivos que serão substituídos

```bash
cd ~/app_esplendor
rm -rf app/Filament/Admin/Resources app/Filament/Resources app/Filament/Pages   # cadastros gerados (o pacote traz os prontos)
rm -f  app/Models/Vistoriador.php      # virou Colaborador
rm -f  routes/api-whatsapp.php routes/console-checklist.php   # se existirem (arquivos antigos)
```

## 3. Copie o pacote

**Pelo cPanel:** Gerenciador de Arquivos → entre em `app_esplendor` → **Carregar** o `esplendor-completo.zip` → clique nele → **Extrair** na própria pasta `app_esplendor` → confirme a substituição.

**Ou pelo terminal** (depois de enviar o zip para a pasta):

```bash
cd ~/app_esplendor
unzip -o esplendor-completo.zip
rm esplendor-completo.zip
```

O zip só tem as pastas `app/`, `config/`, `database/`, `resources/`, `routes/`, `tests/` e `docs/`.
O `.env`, o `vendor/` e o `bootstrap/` **não são tocados**.

## 4. Rode os comandos

```bash
cd ~/app_esplendor
composer dump-autoload
php artisan migrate
php artisan db:seed --class=OperacaoSeeder
php artisan optimize:clear
```

- O `migrate` só roda o que ainda não rodou. Ele **não** apaga dados.
- O `OperacaoSeeder` cria os tipos de serviço e os 11 contratos com a programação. Pode rodar de novo sem duplicar.
- **Não** rode o `ChecklistModelosSeeder` de novo: ele recria os itens dos checklists.

## 5. Agendamento (uma vez só)

cPanel → **Cron Jobs** → a cada minuto (`* * * * *`):

```
cd ~/app_esplendor && php artisan schedule:run >/dev/null 2>&1
```

## 6. Confira

1. Abra `https://app.esplendortransportes.com.br/admin`. O menu deve ter:
   - **Operação:** Aderência do dia, Controle de quilometragem, Partidas, Checklists
   - **Cadastros:** Contratos, Clientes, Veículos, Colaboradores, Tipos de serviço, Empresas
   - **Administração:** Usuários do painel
2. Em **Colaboradores**, edite o seu cadastro: marque **Vistoriador** e **Motorista**, escolha a rota (ex.: MOVO) e salve.
3. No WhatsApp, mande uma placa → escolha **Quilometragem** → **Entrada** → informe o km.
4. Abra **Aderência do dia**: a partida aparece no contrato, no turno da manhã.

## Se algo der erro

Rode e me mande o resultado:

```bash
tail -n 40 storage/logs/laravel.log | grep -v '^#'
```
