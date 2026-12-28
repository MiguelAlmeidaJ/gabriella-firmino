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

## Atualização do painel — gestão de propostas

Para uma instalação existente:

1. Faça backup do banco e dos arquivos atuais. Evite usar o painel enquanto atualiza.
2. No phpMyAdmin, selecione o banco da aplicação e execute **uma única vez** `database/migrations/001_response_workflow.sql` (usuário com permissão ALTER). A migração preserva os registros e os usuários; respostas lidas passam a Não Respondida e as não lidas permanecem Novas. Para uma instalação nova, importe apenas `database/schema.sql` atualizado.
3. Publique os arquivos atualizados, mantendo o `app/config.php` e o document root atuais. A nova página administrativa depende de `app/questionnaire.php`, `app/response-management.php` e `public/admin/workflow.js`, além das alterações em `public/admin/index.php`, `public/admin/style.css` e `public/submit.php`. Não exponha os diretórios privados.
4. Entre no painel e confira os registros existentes. Ao abrir uma resposta Nova, ela se torna Não Respondida. Clique no selo de status para alterar a etapa. Ao selecionar Aceita, informe um valor positivo em reais. O valor pode ser ajustado voltando ao mesmo status; um valor anterior fica guardado caso a etapa seja alterada, mas só propostas Aceitas entram no total contratado.
5. Use Editar para corrigir informações e respostas, ou Excluir para remover uma resposta específica definitivamente (com confirmação). Nenhuma resposta é excluída automaticamente pela migração.

Testes de validação (na raiz do projeto, usando PHP 8.1+):

```bash
php tests/response-management.php
php -l public/admin/index.php
php -l public/submit.php
```

Para verificar a atualização com um banco de testes: envie um novo questionário, abra-o, altere para Respondida, aceite com um valor em reais, confira o valor e os indicadores, edite os dados, confira os filtros e exclua somente o registro de teste. Confirme que outras respostas permanecem intactas.
