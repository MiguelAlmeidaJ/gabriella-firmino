# Gabriella Firmino — Questionário musical

Aplicação PHP 8.1+ e MySQL 5.7+ (ou MySQL 8), sem Composer e sem Node.js. Formulário público em etapas, envio persistente e painel privado de respostas com login, busca, filtros e status de leitura.

## Instalação

1. Crie o banco MySQL e um usuário restrito a ele no painel da hospedagem. Exemplo de nome: `gabriella_firmino`. Algumas hospedagens acrescentam prefixo à conta.
2. Importe `database/schema.sql` nesse banco pelo phpMyAdmin ou CLI. Para o usuário da aplicação, bastam SELECT, INSERT, UPDATE e DELETE no banco; a importação do schema pode usar um usuário de instalação com CREATE.
3. Copie `app/config.example.php` para `app/config.php` e preencha os dados reais do banco. Não versione o arquivo. Mantenha `secure_cookies` em true no site com HTTPS. Configure PHP com PDO MySQL e, preferencialmente, mbstring e display_errors=Off.
4. Configure a raiz pública/document root do domínio ou subdomínio para a pasta `public/`. Nunca exponha `app/`, `scripts/` ou `database/` pela web. Se o provedor separar public_html e arquivos privados, mantenha a estrutura relativa ou ajuste os caminhos require para os arquivos privados. Use HTTPS.
5. Pelo SSH, na raiz do repositório, execute em Bash:
   ```bash
   read -r -s -p "Senha da Gabriella (12+ caracteres): " ADMIN_PASSWORD; echo
   printf '%s\n' "$ADMIN_PASSWORD" | php scripts/create-admin.php gabriella
   unset ADMIN_PASSWORD
   ```
   O comando cria o usuário gabriella ou redefine sua senha, armazenando apenas o hash. Não há senha padrão no repositório.
6. Abra o domínio para o formulário e `/admin/` para o painel (login em `/admin/login`). O arquivo `public/.htaccess` configura as URLs amigáveis no Apache 2.4 com mod_rewrite e AllowOverride habilitados. Faça um envio de teste e confirme que aparece na lista.

## Teste local

Com MySQL disponível e configuração criada, coloque `secure_cookies` como false exclusivamente no ambiente local HTTP:
```bash
php -S localhost:8080 -t public scripts/router.php
```
Acesse http://localhost:8080/ e http://localhost:8080/admin/.

## Segurança e dados

- Consultas parametrizadas com PDO e validação de entrada no servidor.
- Senhas com password_hash/password_verify, sessão regenerada no login, expiração por inatividade, CSRF e logout por POST.
- Limitação de tentativas de login por endereço IP; configure proteção adicional/rate limiting no proxy ou hospedagem, especialmente no formulário público.
- Respostas com autorização explícita, somente consultáveis após login. Não exponha credenciais nem dados de noivas no GitHub. Defina política de retenção e backup protegido adequada.
- O endereço do Site anterior é apenas um protótipo estático: publique esta aplicação em um servidor PHP com MySQL para começar a receber respostas no painel.
