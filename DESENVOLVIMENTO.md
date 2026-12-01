# Desenvolvimento

Checklist rápido do estado atual e da validação pendente.

## Implementado

- [x] Instalador web com criação de banco, perfis, permissões, usuários e licença inicial
- [x] Autenticação, RBAC, middleware de segurança, CSRF e licenciamento com assinatura HMAC
- [x] Áreas públicas, admin, professor, aluno e proprietário com rotas registradas
- [x] CRUD de cursos, módulos, aulas e materiais
- [x] Matrículas, progresso, avaliações, certificados, notificações e relatórios
- [x] Carrinho, checkout, pedidos, pagamentos, assinaturas, cupons e comissões
- [x] Schema completo, migration inicial e seed de exemplo
- [x] Smoke test CLI standalone

## Restante para QA manual

- [ ] Preencher credenciais dos gateways de pagamento e validar webhooks reais
- [ ] Configurar SMTP e testar recuperação de senha/notificações por e-mail
- [ ] Confirmar instalação das dependências `dompdf/dompdf`, `phpmailer/phpmailer` e `endroid/qr-code` via Composer
- [ ] Criar/validar `app/Views/owner/license.php`, apontada como `FAIL` pelo smoke test
- [ ] Executar testes de navegador: login, RBAC, formulários CSRF, upload, checkout e emissão de certificado
- [ ] Validar backup via `C:\xampp\mysql\bin\mysqldump.exe` e restauração em ambiente de teste

## Comandos

```powershell
composer install
```

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }
```

```powershell
& "C:\xampp\php\php.exe" tests\run.php
```
