# W&D Ensino Online ERP

Plataforma ERP de ensino online em PHP 8.2 com painéis de administração, professor, aluno e proprietário.

## Requisitos

- XAMPP com PHP 8.2+ (extensões PDO, pdo_mysql, mbstring, openssl, curl e json)
- MySQL 8 ou MariaDB 10+
- Composer

## Instalação

1. Copie/clone o projeto para `C:\xampp\htdocs\wd-ensino-online`.
2. Execute `composer install` na pasta do projeto.
3. Inicie Apache e MySQL no XAMPP.
4. Acesse `http://localhost/wd-ensino-online/install.php`.
5. Informe os dados do banco, a URL base e as senhas de proprietário e administrador (mínimo de 10 caracteres). As credenciais são criadas pelo instalador.
6. Após a instalação, remova/ proteja o instalador conforme seu ambiente e use `storage/installed.lock`.

## URLs

- Início: `http://localhost/wd-ensino-online/`
- Login: `http://localhost/wd-ensino-online/login`
- Admin: `http://localhost/wd-ensino-online/admin`
- Professor: `http://localhost/wd-ensino-online/professor`
- Aluno: `http://localhost/wd-ensino-online/aluno`
- Proprietário/licenças: `http://localhost/wd-ensino-online/proprietario/licencas`

## Módulos

- Site público: página inicial, busca, cursos, categorias, páginas, contato e verificação de certificados
- Autenticação: login, registro, recuperação e redefinição de senha, bloqueio por tentativas
- Administração: dashboard, configurações, logs, permissões, backup e CRUD genérico
- Cursos: categorias, cursos, módulos, aulas, materiais, ordenação e publicação
- Alunos: matrículas, progresso, anotações, favoritos, listas, avaliações, dúvidas, certificados e notificações
- Professores: cursos, alunos, dúvidas, avaliações, relatórios, comissões e perfil
- Financeiro: carrinho, checkout, pedidos, pagamentos, assinaturas, cupons e comissões
- Licenciamento: ativação, renovação, suspensão, validação por assinatura HMAC e bloqueio por vencimento
- Relatórios: exportação e indicadores operacionais

## Segurança

- CSRF: tokens validados em formulários e requisições sensíveis.
- PDO: consultas preparadas e `PDO::ERRMODE_EXCEPTION`.
- RBAC: perfis e permissões por módulo com middleware de papéis.
- Uploads: validação de tipo/tamanho e armazenamento fora do executor PHP.
- Licença: assinatura HMAC com `APP_KEY`, verificação de data e trilha de auditoria.
- Senhas: `password_hash()`/`password_verify()`; o instalador nunca usa senhas fixas.

## Backup

O caminho padrão do `mysqldump` é `C:\xampp\mysql\bin\mysqldump.exe`, configurável em `configuracoes.mysqldump_path`. Backups gerados ficam em `storage/backups`.

## Testes

```powershell
& "C:\xampp\php\php.exe" tests\run.php
```
