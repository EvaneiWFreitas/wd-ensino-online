<<<<<<< HEAD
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
=======
# 🎓 W&D — Ensino Online ERP

## 📌 Sobre o Projeto

O **W&D — Ensino Online ERP** é um sistema de gerenciamento educacional desenvolvido para oferecer uma solução completa de ensino a distância (EAD), permitindo a administração de cursos, videoaulas, alunos, professores, matrículas, avaliações, certificados e operações financeiras em uma única plataforma.

O projeto foi idealizado para atender escolas, instituições de ensino, cursos profissionalizantes, empresas de treinamento, igrejas e produtores de conteúdo educacional.

A plataforma possui uma arquitetura modular, interface responsiva e estrutura preparada para futuras expansões comerciais, incluindo licenciamento e comercialização do sistema como serviço (SaaS).

## 🎯 Objetivos

- Centralizar a administração de instituições de ensino.
- Disponibilizar cursos e videoaulas online.
- Gerenciar alunos e professores.
- Automatizar matrículas e acompanhamento acadêmico.
- Controlar pagamentos e assinaturas.
- Emitir certificados digitais.
- Oferecer relatórios gerenciais.
- Permitir licenciamento e comercialização da plataforma.

## 🚀 Funcionalidades do Sistema

### 🌐 1. Site Público

- Página inicial institucional.
- Catálogo de cursos.
- Pesquisa de cursos.
- Cursos gratuitos e pagos.
- Categorias de ensino.
- Professores em destaque.
- Apresentação de planos.
- Depoimentos.
- Perguntas frequentes.
- Formulário de contato.
- Gerenciamento de conteúdo pelo administrador.

### 🔐 2. Painel Administrativo

- Dashboard com indicadores.
- Gerenciamento de alunos.
- Gerenciamento de professores.
- Gerenciamento de cursos.
- Gerenciamento de categorias.
- Gerenciamento de módulos e aulas.
- Controle de matrículas.
- Gerenciamento financeiro.
- Controle de pagamentos.
- Gerenciamento de assinaturas.
- Administração de certificados.
- Gerenciamento de avaliações.
- Controle de permissões.
- Relatórios gerenciais.
- Configurações gerais.
- Logs de atividades.

### 👨‍🎓 3. Área do Aluno

- Cadastro e autenticação.
- Perfil individual.
- Meus cursos.
- Cursos em andamento.
- Cursos concluídos.
- Acompanhamento de progresso.
- Reprodução de videoaulas.
- Histórico de estudos.
- Materiais complementares.
- Anotações.
- Avaliações.
- Certificados.
- Notificações.
- Histórico de pagamentos.

### 👨‍🏫 4. Área do Professor

- Perfil profissional.
- Gerenciamento de cursos autorizados.
- Cadastro de módulos.
- Cadastro de aulas.
- Upload de materiais.
- Acompanhamento de alunos.
- Respostas às dúvidas.
- Avaliações recebidas.
- Relatórios de desempenho.
- Controle de comissões.

### 🎥 5. Gerenciamento de Cursos e Videoaulas

- Cadastro de cursos.
- Organização por categorias.
- Módulos e aulas.
- Videoaulas.
- Integração com YouTube e Vimeo.
- Materiais em PDF.
- Apostilas e apresentações.
- Controle de acesso às aulas.
- Acompanhamento do tempo assistido.
- Retomada da última aula.
- Controle de conclusão.

### 💳 6. Módulo Financeiro

- Venda de cursos.
- Venda de pacotes.
- Planos de assinatura.
- Cupons promocionais.
- Pedidos e faturas.
- Controle de pagamentos.
- Histórico financeiro.
- Reembolsos.
- Comissões.
- Relatórios de receitas.
- Integração com gateways de pagamento.

### 📝 7. Avaliações e Certificados

- Questionários.
- Questões de múltipla escolha.
- Questões verdadeiro ou falso.
- Banco de questões.
- Correção automática.
- Nota mínima.
- Controle de tentativas.
- Emissão de certificados em PDF.
- Código de autenticidade.
- QR Code.
- Validação pública de certificados.

### 🔑 8. Sistema de Licenciamento e Bloqueio

O sistema contará com um módulo de licenciamento para permitir sua futura comercialização e locação.

Recursos previstos:

- Ativação por 30 dias.
- Ativação por 60 dias.
- Ativação por 90 dias.
- Ativação por 180 dias.
- Ativação por 365 dias.
- Períodos personalizados.
- Licença ilimitada.
- Renovação de licença.
- Suspensão e reativação.
- Controle de vencimento.
- Histórico de licenciamento.
- Tela de bloqueio por vencimento.
- Painel exclusivo do proprietário do sistema.

O licenciamento deverá ser validado no servidor, com registros de alterações e proteção das operações administrativas.

## 🛠️ Tecnologias Utilizadas

| Tecnologia | Finalidade |
|---|---|
| PHP 8.2+ | Backend |
| MySQL / MariaDB | Banco de dados |
| PDO | Conexão segura com banco |
| HTML5 | Estrutura das páginas |
| CSS3 | Estilização |
| Bootstrap 5 | Interface responsiva |
| JavaScript | Interatividade |
| AJAX | Comunicação assíncrona |
| Bootstrap Icons | Ícones |
| Chart.js | Gráficos |
| PHPMailer | Envio de e-mails |
| Apache | Servidor web |
| XAMPP | Ambiente de desenvolvimento |

## 📂 Estrutura do Projeto

```text
wd-ensino-online/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Services/
│   ├── Middleware/
│   ├── Helpers/
│   └── Views/
│
├── config/
│
├── database/
│   ├── migrations/
│   └── seeds/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── img/
│   │   └── fonts/
│   ├── uploads/
│   └── index.php
│
├── routes/
│
├── storage/
│   ├── logs/
│   ├── cache/
│   ├── certificates/
│   └── backups/
│
├── resources/
│   └── views/
│
├── tests/
│
├── vendor/
│
├── .env
├── .env.example
├── .htaccess
├── composer.json
├── README.md
└── install.php
```

*Estrutura de referência prevista para o projeto; os diretórios poderão evoluir durante o desenvolvimento.*

## 💻 Instalação e Configuração

### 1. Requisitos

Antes de iniciar, tenha instalado:

- XAMPP.
- PHP 8.2 ou superior.
- MySQL ou MariaDB.
- Apache.
- Composer, caso necessário para as dependências.

### 2. Clonar o repositório

Abra o terminal e execute:

```bash
cd C:\xampp\htdocs

git clone https://github.com/EvaneiWFreitas/wd-ensino-online.git
```

### 3. Entrar na pasta

```bash
cd wd-ensino-online
```

### 4. Instalar dependências

Caso o projeto possua dependências Composer:

```bash
composer install
```

### 5. Criar o banco de dados

Acesse o phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Crie um banco de dados chamado:

```sql
wd_ensino_online
```

Configure o arquivo `.env` com os dados do seu ambiente local, seguindo o `.env.example`.

Exemplo de configuração:

```env
APP_NAME="W&D Ensino Online"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/wd-ensino-online/public

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=wd_ensino_online
DB_USER=root
DB_PASS=
```

**Importante:** adapte as variáveis ao formato efetivamente utilizado pelo sistema. Não publique o arquivo `.env` no GitHub.

### 6. Executar o sistema

Inicie o Apache e o MySQL no painel do XAMPP.

Acesse:

```text
http://localhost/wd-ensino-online/public/
```

Se o projeto possuir instalador, siga as instruções apresentadas na tela para concluir a configuração inicial.

## 🔒 Segurança

O projeto deverá seguir boas práticas de desenvolvimento seguro:

- PDO e prepared statements.
- Proteção contra SQL Injection.
- Proteção contra XSS.
- Proteção contra CSRF.
- Hash seguro de senhas.
- Controle de sessões.
- Controle de permissões.
- Validação de arquivos enviados.
- Proteção de diretórios privados.
- Logs de atividades.
- Proteção de credenciais.
- Boas práticas de privacidade e LGPD.

## 📊 Relatórios e Indicadores

A plataforma deverá disponibilizar informações gerenciais como:

- Total de alunos cadastrados.
- Total de professores.
- Total de cursos publicados.
- Matrículas realizadas.
- Cursos mais vendidos.
- Cursos mais acessados.
- Taxa de conclusão.
- Receitas por período.
- Pagamentos pendentes.
- Certificados emitidos.
- Desempenho dos professores.

## 🔮 Melhorias e Expansões Futuras

- Aplicativo mobile.
- Aulas ao vivo.
- Integração com WhatsApp Business.
- Assistente educacional com inteligência artificial.
- Gamificação.
- Programa de afiliados.
- Marketplace de cursos.
- Multi-instituições.
- Integração com novas plataformas de pagamento.
- Streaming profissional de videoaulas.

## 👨‍💻 Desenvolvedor

**W&D — Ensino Online ERP**

Desenvolvimento: **Evanei Freitas - Willian Nascimento(Sairú)**

GitHub:  
https://github.com/EvaneiWFreitas

Repositório do projeto:  
https://github.com/EvaneiWFreitas/wd-ensino-online

## 📄 Licença

Projeto de desenvolvimento próprio.

Os termos de distribuição, utilização comercial, licenciamento e propriedade intelectual deverão ser definidos pelo responsável pelo projeto.

---

**W&D — Ensino Online ERP**

*Tecnologia, conhecimento e educação em uma única plataforma.* 🎓
>>>>>>> b9e3ce7614f9dbebe5c5b2781051bc602f53c2d8
