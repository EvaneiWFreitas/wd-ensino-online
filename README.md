# 🎓 W&D — Ensino Online ERP

Plataforma ERP completa de ensino online (EAD) em PHP 8.2+ com painéis de **Administração**, **Professor**, **Aluno** e **Proprietário (Licenciamento)**.

## 📌 Sobre o Projeto

O **W&D — Ensino Online ERP** centraliza a gestão de cursos, videoaulas, alunos, professores, matrículas, avaliações, certificados digitais com QR Code e operações financeiras em uma arquitetura modular com interface responsiva.

## Requisitos

- XAMPP com PHP 8.2+ (extensões `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `json`)
- MySQL 8+ ou MariaDB 10+
- Composer

## Instalação

1. Copie/clone o projeto para `C:\xampp\htdocs\wd-ensino-online`.
2. Execute `composer install` na pasta do projeto.
3. Inicie Apache e MySQL no XAMPP.
4. Acesse `http://localhost/wd-ensino-online/install.php`.
5. Informe os dados do banco (`wd_ensino_online`), a URL base e as senhas do proprietário e do administrador (mínimo de 10 caracteres). As credenciais iniciais são criadas pelo instalador.
6. Após a instalação, `storage/installed.lock` e `.env` serão gerados automaticamente; proteja ou remova `install.php` em produção.

## URLs principais

- Início: `http://localhost/wd-ensino-online/`
- Login: `http://localhost/wd-ensino-online/login`
- Cadastro: `http://localhost/wd-ensino-online/registrar`
- Admin: `http://localhost/wd-ensino-online/admin`
- Professor: `http://localhost/wd-ensino-online/professor`
- Aluno: `http://localhost/wd-ensino-online/aluno`
- Proprietário / Licenças: `http://localhost/wd-ensino-online/proprietario/licencas`
- Verificação de certificados: `http://localhost/wd-ensino-online/certificado/verificar`

## 🚀 Funcionalidades e Módulos

- **Site público**: página inicial institucional, catálogo, busca, cursos gratuitos e pagos, categorias, professores em destaque, planos, depoimentos, FAQ, páginas institucionais, contato e validação pública de certificados.
- **Autenticação**: login, registro com consentimento LGPD, recuperação e redefinição de senha, bloqueio temporário por tentativas inválidas.
- **Painel Administrativo**: dashboard com indicadores e gráficos, usuários, perfis, permissões granulares, categorias, planos, produtos, pedidos, pagamentos, assinaturas, comissões, despesas, cupons, banners, depoimentos, FAQ, páginas, menus, configurações gerais, logs de auditoria, backup e CRUD genérico.
- **Cursos e Videoaulas**: cursos, módulos, aulas (vídeo YouTube/Vimeo, texto, link, ao vivo), materiais em PDF/ZIP/PPTX, ordenação e publicação/duplicação.
- **Área do Aluno**: dashboard, matrículas gratuitas e pagas, player de aulas com retomada de progresso, materiais complementares, anotações, favoritos, lista de desejos, dúvidas ao professor, avaliações com correção automática, certificados em PDF com QR Code, histórico financeiro e notificações.
- **Área do Professor**: dashboard, cursos autorizados, alunos matriculados, respostas às dúvidas, avaliações recebidas, relatórios de desempenho, comissões e perfil profissional.
- **Financeiro**: carrinho, checkout, cupons promocionais, pedidos, pagamentos (manual, Mercado Pago, Stripe, PagSeguro), webhooks com verificação na API do provedor, assinaturas e comissões.
- **Licenciamento (Proprietário)**: ativação (30, 60, 90, 180, 365 dias, personalizado ou ilimitado), renovação, suspensão/reativação, validação por assinatura HMAC com `APP_KEY`, histórico e tela de bloqueio por vencimento.
- **Relatórios**: indicadores operacionais por período com exportação em CSV, XLS e PDF.

## 🔒 Segurança

- CSRF: tokens validados em formulários e requisições sensíveis.
- PDO: consultas preparadas (`prepared statements`) e `PDO::ERRMODE_EXCEPTION`.
- RBAC: perfis e permissões por módulo com middleware de papéis.
- Uploads: validação por MIME/extensão/tamanho e armazenamento protegido em `public/uploads`.
- Licença: assinatura HMAC-SHA256 com `APP_KEY`, verificação de data e trilha de auditoria.
- Senhas: `password_hash()` / `password_verify()`; o instalador nunca usa senhas fixas.

## 💾 Backup

O caminho padrão do `mysqldump` é `C:\xampp\mysql\bin\mysqldump.exe`, configurável em `configuracoes.mysqldump_path`, com fallback em PHP via PDO. Backups gerados ficam em `storage/backups`.

## 🧪 Testes

```powershell
& "C:\xampp\php\php.exe" tests\run.php
```

## 👨‍💻 Autores

**W&D — Ensino Online ERP** — Desenvolvimento: **Evanei Freitas** & **Willian Nascimento (Sairú)**

Repositório: https://github.com/EvaneiWFreitas/wd-ensino-online
