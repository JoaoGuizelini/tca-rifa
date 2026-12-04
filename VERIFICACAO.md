# Verificação da entrega

## Sanctum com tokens Bearer — 03/12/2026

- Implementada a mudança solicitada para `laravel/sanctum` 4.5.0, com HasApiTokens, TokenRepository e migration individual personal_access_tokens. Login/cadastro retornam token, token_type, expires_at e user; tokens têm validade de oito horas e hash no banco. Logout revoga apenas o token atual.
- Rotas mantêm os arquivos separados e passam a usar o grupo api stateless, com auth:sanctum, access e permission nas rotas de domínio. /api/csrf e auth.session foram removidos. Logout exige Sanctum sem negar saída a contas suspensas. Cookies/sessões web não autenticam a API. Matriz mantida em 24 recursos/42 grants.
- Svelte usa sessionStorage por aba e Authorization Bearer com credentials omit; limpa token no logout/401. Fotos privadas usam fetch e blob URLs, e documentos usam download autenticado. Token não é colocado em URLs. Auditoria usa guard sanctum e permanece sem registrar tokens.
- `php tests/token_authentication.php` passou em SQLite, incluindo suítes funcional, de permissões e de auditoria. Testou token real, contrato, hash, validade, ausência/token inválido, logout por dispositivo, expiração, suspensão, revogação de grants e rejeição de sessão web. Os helpers das suítes usam tokens reais e os testes antigos foram adaptados.
- `php tests/simplification_migration.php` e `php tests/role_migration.php` passaram em SQLite. `php -d extension=pdo_mysql tests/mysql_architecture.php` e o cenário simplification passaram em MySQL descartável, incluindo concorrência, permissões, auditoria, tokens e mensagens. A suíte de mensagens limpa apenas seu cache array isolado para não herdar o orçamento de throttle dos testes de autenticação.
- `npm run check`: zero erros/avisos. `npm run build`: compilação concluída. `npm run test:e2e` passou no Edge, incluindo recarregamento mantendo acesso, cookie sem Bearer rejeitado, token revogado após logout, cadastro, fotos, documento privado, auditoria e demais fluxos. Nenhuma exceção JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_7e5ca8ca4f3d975c`.
- Migration aplicada no MySQL local após backup `.runtime/bilhete-before-sanctum-20261203-135304.sql`. Dados anteriores, auditoria, recursos e permissões comparados e preservados, sem seed. Schema atual: onze tabelas além de migrations. Sessões anteriores exigem novo login. Limpeza nativa de tokens expirados agendada diariamente, com retenção de 24 horas após expirar. Site principal mantido desligado.

## Mensagens de validação em português — 03/12/2026

- Ampliadas as traduções de validação e os nomes legíveis dos campos em `lang/pt_BR/validation.php`, incluindo regra prohibited, arquivos, limites e campos de auditoria. `lang/pt_BR.json` traduz o resumo de múltiplos erros do Laravel.
- Requests passaram a fornecer mensagens contextuais para cadastro, categorias, campanhas, sorteio, reservas, documentos, decisões, suspensão e auditoria. CategoryRequest usa BaseRequest, preservando a autorização por middleware/Policies. Regras, normalização, chaves JSON e códigos HTTP mantidos; nenhum texto é convertido automaticamente para maiúsculas.
- `php tests/validation_messages.php` passou em SQLite isolado, conferindo mensagens HTTP reais: obrigatoriedade, duplicidade de e-mail/CPF/categoria, telefone, confirmação de senha, datas, preço, quantidade, categoria inexistente, foto única/4 MB, documento/5 MB, números repetidos/limite de 50, vencedor automático, decisões e auditoria. O resumo de múltiplos erros ficou em português, sem placeholders expostos.
- `php tests/audit_architecture.php` e `php -d extension=pdo_mysql tests/mysql_architecture.php` passaram, incluindo fluxos funcionais, permissões, auditoria, concorrência e a nova suíte de mensagens. Bancos de teste isolados; nenhuma migration ou alteração no banco principal.
- `npm run test:e2e` passou no Edge, conferindo também a mensagem em português para categoria duplicada e a continuidade do cadastro válido. Nenhuma exceção JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_fbab9f5972fe2e06`. Servidores temporários encerrados e site principal mantido desligado.

## Histórico individual com audit($id) — 01/12/2026

- Adicionados audit($id, $filters = []) a BaseRepository e BaseService, seguindo o ZIP, com relação audits(), responsável, filtro por evento e paginação. AuditRepository reutiliza o método base por entidade, mantendo a serialização da consulta global.
- O modo record=1 na rota existente /api/admin/auditoria exige entity e entity_id e passa pela mesma autorização audit.index. Não houve migrations, novos recursos/grants ou alteração de URLs. IDs inexistentes retornam 404; o histórico de registros excluídos continua consultável na pesquisa global.
- Botão Ver histórico na página da campanha para administradores e nas listas administrativas de campanhas, organizadores, usuários e categorias. A consulta só é feita ao abrir; filtros de entidade/ID ficam fixos nesse modo.
- `php tests/audit_architecture.php` e `php -d extension=pdo_mysql tests/mysql_architecture.php` passaram em bancos isolados. Cobriram delegação de BaseService/BaseRepository, isolamento por entidade/ID nas cinco entidades auditadas, validação, ID inexistente, registro excluído, acesso anônimo, participante/organizador e revogação administrativa, além das suítes anteriores.
- `npm run check` passou sem erros/avisos; `npm run build` concluiu a compilação. `npm run test:e2e` passou no Edge, incluindo abrir/fechar o histórico de uma campanha e ausência do controle para participante. Nenhuma exceção JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_57dcfabec0fe6b4f`. Site principal mantido desligado.

## Rotas separadas por responsabilidade — 01/12/2026

- `web.php` passou a carregar `auth.php` (cadastro/login/logout/CSRF), `api.php` (aplicação autenticada) e `admin.php` (administração e auditoria), mantendo `console.php` para comandos/agendamentos. Todos os arquivos HTTP continuam no grupo web, com sessões e CSRF; api.php não é registrado como grupo stateless no bootstrap.
- Snapshot das 27 rotas antes/depois confirmou igualdade de URLs, métodos, nomes, controllers, middlewares resolvidos e restrições de parâmetros, inclusive throttle, access, auth.session e permission. Nenhuma alteração de banco ou grants.
- `php tests/audit_architecture.php` passou em SQLite isolado, incluindo a suíte funcional, sorteio, permissões e auditoria.
- `npm run test:e2e` passou no Edge com sessões e CSRF reais, cobrindo os fluxos da aplicação e auditoria, sem exceções JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_4275df24fa3e455c`. Banco e servidores temporários encerrados; site principal mantido desligado.

## Auditoria conforme o ZIP — 01/12/2026

- Instalado por Composer `owen-it/laravel-auditing` 14.0.7, da mesma linha 14 do ZIP e compatível com Laravel 13. Models Campaign, Category, Organizer, Reservation e User implementam o contrato e usam o trait Auditable. Criados Model Audit, configuração, migration e consulta em camadas.
- Auditoria registra responsável, entidade, data, evento e valores anteriores/novos de campos permitidos. Senhas, tokens, CPF, telefone, e-mail e documentos são excluídos; URL não inclui query. Alterações em massa de contas, organizadores e confirmações passaram a gravar Models para disparar os eventos. Transações preservam a atomicidade entre entidade e auditoria.
- Criada a aba Administração → Auditoria, com filtros e paginação. GET /api/admin/auditoria exige audit.index via PermissionService; grant inicial só administrativo. Não há endpoints de edição/exclusão do histórico. Não foram restauradas activities ou notificações.
- `php tests/audit_architecture.php` passou em SQLite, incluindo permissões e fluxos funcionais. Cobriu eventos das cinco entidades, responsável e resultado do sorteio, confirmação/expiração, decisões, suspensão, CRUD, dados privados excluídos, URL sem token, filtros, paginação, revogação, rollback transacional e falha de gravação de auditoria. Também validou rollback/reaplicação das três migrations, preservação de dados principais e de um grant revogado.
- `php -d extension=pdo_mysql tests/mysql_architecture.php` passou, incluindo a suíte de auditoria e concorrência de reservas. As suítes de simplificação passaram em SQLite e MySQL; a migração de papéis passou em SQLite. Todos usaram bancos isolados.
- `npm run check` passou sem erros/avisos e `npm run build` concluiu a compilação. `npm run test:e2e` passou no Edge, incluindo consulta de auditoria do sorteio, filtros, responsável e valores antes/depois. Nenhuma exceção JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_781e63e3080dbc60`.
- Três migrations aplicadas no MySQL local após backup `.runtime/bilhete-before-audit-20261201-143144.sql`. Dados e grants anteriores comparados e preservados, sem seed. Schema atual: dez tabelas além de migrations; 24 recursos e 42 permissões padrão.
- Histórico inicia após a instalação; não há reconstrução retroativa. Login/logout não geram eventos próprios. Tarefas automáticas/cadastro sem sessão têm responsável nulo. O rollback elimina os novos registros de auditoria. Site principal mantido desligado.

## Controllers na subpasta Api — 01/12/2026

- Movidos os sete controllers da API para `app/Http/Controllers/Api`, com namespaces e imports das rotas atualizados. Classe base Controller mantida no diretório original. URLs, nomes, middlewares e contratos JSON preservados.
- `php tests/permission_architecture.php` passou em SQLite isolado, incluindo fluxos funcionais, sorteio e autorização. `php artisan route:list --path=api --except-vendor` confirmou as 26 rotas apontando para os controllers Api. Site principal mantido desligado.

## Formatação e legibilidade — 01/12/2026

- Padronizados indentação, espaçamento e quebras de linha no código PHP, Svelte, JavaScript e CSS, incluindo testes. Adicionado `.editorconfig` na pasta de trabalho com quatro espaços para PHP e dois para os demais arquivos. A alteração preserva regras de negócio, contratos JSON e estrutura do banco.
- Suítes de permissões, atualização com dados legados e migração de papéis passaram em SQLite. A suíte MySQL passou com permissões, sorteio e concorrência de reservas em banco descartável.
- `npm run check` passou sem erros ou avisos; `npm run build` concluiu a compilação.
- `npm run test:e2e` passou no Edge, incluindo sorteio, campanhas, reservas e documentos, sem exceções JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_c3752a1ab2cd9aa5`. Os servidores temporários foram encerrados; site principal permanece desligado.

## Sorteio automático — 01/12/2026

- Escolha manual substituída por sorteio no servidor com `random_int`, com chances iguais por número confirmado. Acionado pelo organizador no Estúdio após o período; não é executado por agendamento.
- O sorteio mantém autorização, propriedade, bloqueio da campanha e transação. Persiste vencedor e encerramento juntos; rejeita escolha manual, repetição, prazo não encerrado e ausência de números confirmados. Não modifica schema nem permissões.
- `php tests/permission_architecture.php` e `php -d extension=pdo_mysql tests/mysql_architecture.php` passaram nesta alteração. Testes cobrem elegibilidade (excluindo números livres, pendentes e expirados), prazo, autorização, escolha manual rejeitada, resultado persistido, repetição bloqueada e campanha vazia preservada. A suíte MySQL também preservou os testes de concorrência de reservas.
- `npm run check`: zero erros e avisos. `npm run build`: compilação concluída.
- `npm run test:e2e` passou no Edge, incluindo o clique em Sortear ganhador, resultado entre os números confirmados, encerramento e remoção do botão após o sorteio. Nenhuma exceção JavaScript. Artefatos: `frontend/test-results/bilhete_browser_test_0b42ed06114e01bf`. Banco e servidores de teste encerrados ao final; site principal mantido desligado.

## Perfil de consulta e remoções adicionais — 20/11/2026

- Retirados edição de perfil, recuperação/redefinição de senha e pausa/retomada de campanhas. O perfil conserva os dados do cadastro e fica somente para consulta. Cadastro e login permanecem disponíveis.
- A API retorna 404 para os endpoints de edição e recuperação removidos e 422 para ações de pausa/retomada. As permissões continuam verificadas no banco, com preservação de propriedade e proteção de atributos.
- Suítes de permissões, migração de papéis e atualização com dados legados passaram em SQLite. As suítes funcional, de permissões e de atualização passaram em MySQL descartável, incluindo concorrência real: uma reserva aceita e outra rejeitada para o mesmo número.
- `npm run check` passou com zero erros e avisos; `npm run build` concluiu a compilação.
- `npm run test:e2e` passou no Edge com banco e servidores temporários, incluindo perfil sem formulário, ausência de recuperação e pausa/retomada, login/cadastro, reservas/confirmação, campanhas, categorias e documentos. Nenhuma exceção JavaScript foi registrada. Artefatos: `frontend/test-results/bilhete_browser_test_4360fc9a1f202130`.
- As quatro migrations de 20/11 foram aplicadas no MySQL local após backup em `.runtime/bilhete-before-account-removal-20261120-145845.sql`. Dados principais e grants preservados por comparação antes/depois; não havia campanhas pausadas nessa instalação. Não foram reaplicados seeders.
- Schema final: nove tabelas além de migrations. Matriz padrão: 23 recursos e 41 permissões. Svelte mantém nove telas; os requisitos mínimos do PDF permanecem atendidos. O rollback recria tokens vazios e não recupera o estado pausado anterior; recuperação desses dados exige backup e código compatível.
- As seções seguintes são históricas e podem descrever funcionalidades removidas posteriormente.

## Simplificação solicitada — 15/11/2026

- Retirados favoritos, avaliações, denúncias, destaque, galeria múltipla, notificações internas e atividades. Foram removidos controles da interface, rotas, permissões e classes dos módulos; cada campanha aceita até uma foto.
- `php tests/permission_architecture.php`, `php tests/role_migration.php` e `php -d extension=pdo_mysql tests/mysql_architecture.php` passaram, preservando cadastro, acesso, perfil, papéis, permissões, campanhas, documentos, reservas, confirmação, expiração, resultado e concorrência real no MySQL.
- Testes verificam endpoints retirados retornando 404, ausência das tabelas/campos opcionais, foto única e rejeição de duas fotos com HTTP 422, inclusive na edição, preservando a foto atual.
- `php tests/simplification_migration.php` e `php -d extension=pdo_mysql tests/mysql_architecture.php simplification` passaram com dados legados. Validaram a preservação dos dados principais, da primeira foto e dos grants principais, além de rollback estrutural e reaplicação.
- `npm run check` passou sem erros/avisos e `npm run build` gerou a compilação atualizada. `npm run test:e2e` passou no Edge com schema e storage temporários, verificando os fluxos principais, foto única e ausência dos recursos retirados. Não houve exceções JavaScript. Artefatos: frontend/test-results/bilhete_browser_test_394a806b46dd3448.
- O MySQL local recebeu as oito migrations de remoção após backup SQL em `.runtime/bilhete-before-simplification-20261115-042350.sql`, na pasta de trabalho. Usuários, papéis, organizadores, categorias, campanhas (exceto destaque/fotos excedentes), reservas, números e permissões principais foram comparados e preservados.
- A matriz atual possui 24 recursos e 44 permissões. O schema final possui 10 tabelas, além de migrations. Registros opcionais foram removidos; rollback restaura estrutura, não esses dados. O backup permite recuperação com código compatível.
- As seções abaixo são histórico de versões anteriores e podem mencionar funcionalidades que já foram retiradas. O site principal permanece desligado.

## Resource, Permission e PermissionService — 15/11/2026

- Criados Models, Repositories, PermissionService, duas migrações e seeders de recursos e permissões. As 27 rotas protegidas possuem nome e middleware de permissão; Policies usam o serviço e mantêm as regras de domínio.
- `php tests/permission_architecture.php`: passou em SQLite em memória, incluindo a suíte funcional anterior, concessão/revogação imediata, revogação administrativa, troca de papel, suspensão, propriedade, recursos desconhecidos, seeders, integridade e rollback.
- `php tests/role_migration.php`: passou; teste restrito às migrações de Role para continuar independente das migrações posteriores.
- `php -d extension=pdo_mysql tests/mysql_architecture.php`: passou em schema MySQL descartável, incluindo a nova suíte de permissões e dois processos disputando o mesmo número.
- Sintaxe PHP verificada em 109 arquivos sem erros. Migrações e grants iniciais aplicados no MySQL local após backup; dados das tabelas anteriores comparados e preservados. Foram criados 28 recursos e 53 permissões.
- `npm run test:e2e`: passou no Edge com banco, armazenamento e servidores temporários, cobrindo os fluxos da interface Svelte e as novas verificações de permissão. Nenhuma exceção JavaScript registrada. Artefatos em frontend/test-results/bilhete_browser_test_59affca3600654fc. O schema e os servidores de teste foram encerrados ao final.

## Front-end migrado para Svelte — 13/11/2026

- React e JSX substituídos por Svelte 5.57.3, com páginas e componentes separados e estado em runes. APIs, sessões, autorização e banco da aplicação preservados.
- `npm run check`: zero erros e zero avisos. `npm run build`: compilação de produção concluída.
- `npm run test:e2e`: passou no Edge sem janela, com MySQL e armazenamento temporários. Cobriu login/logout, filtros, favoritos, reserva/confirmacão, notificações, avaliação, denúncia, perfil, criação de campanha com foto, edição, aprovação, pausa/retomada/cancelamento, categorias, resposta a denúncia, recuperação, redefinição com token inválido, cadastro e upload/download/aprovação de documento.
- A interface atualiza o papel ao abrir o Estúdio e atualiza os dados ao trocar a aba administrativa. Nenhuma exceção JavaScript foi registrada no navegador durante a suíte.
- Capturas de perfil em tela de 390px e administração em desktop foram geradas. A verificação de largura não encontrou overflow horizontal no perfil móvel. Isso não substitui uma auditoria completa de acessibilidade ou de todos os tamanhos de tela.
- Schema de teste removido ao terminar. Logs e capturas ficam em frontend/test-results e não entram no versionamento. SMTP externo não foi validado.

## Papéis com Model Role — 13/11/2026

- Criados Model, Repository, Service e Seeder de Role. User se relaciona por role_id; middleware e Policies verificam o relacionamento.
- Migração dos usuários existentes aplicada no MySQL local após backup; dados, senhas, suspensão e nomes dos papéis comparados antes/depois e preservados.
- Teste isolado de conversão, rollback, reaplicação e seeder idempotente passou.
- Suíte funcional em MySQL com concorrência passou usando o novo relacionamento. Cadastro com role e role_id administrativos continua recebendo participante.

## Migração completa da arquitetura — 13/11/2026

- Todos os módulos da API e o comando de expiração migrados para Controllers, Services, Repositories e Models. Validações em Requests e regra CPF; permissões por middlewares e Policies.
- Suíte `tests/application_architecture.php` passou em SQLite em memória e em schema MySQL descartável, cobrindo os fluxos descritos em `ARQUITETURA.md`, inclusive uploads, documentos privados e invalidação de sessão após recuperação de senha.
- Concorrência real no MySQL, com dois processos disputando o mesmo número: uma reserva aceita e uma rejeitada com conflito; apenas uma reserva persistida.
- Verificação HTTP no servidor local com MySQL: login, sessão, categorias, catálogo, detalhes, organizador, minha área, estúdio e logout passaram. Mutação sem token CSRF rejeitada com HTTP 419.
- Comando `reservas:expirar` executado com sucesso. As 12 migrações individuais seguem aplicadas no banco local, sem mudanças de esquema nesta refatoração.
- Revisão visual completa e entrega SMTP externa continuam pendentes. Os blocos abaixo mantêm o histórico das verificações anteriores.

## Verificação local da primeira etapa da arquitetura — 13/11/2026

- Sintaxe PHP de app, routes e tests conferida, sem erros.
- `php tests/category_architecture.php`: passou em SQLite em memória, incluindo rotas HTTP, papéis, conta suspensa, validação, CRUD, contrato JSON, relacionamentos, atividades, filtro, paginação e rollback transacional.
- Consulta, criação, edição e exclusão de categoria por HTTP no MySQL local passaram, com sessão de administrador e token CSRF renovado entre mutações. A categoria de teste foi removida.
- A reorganização não modifica o esquema do banco. Os demais testes e limites abaixo descrevem a entrega anterior; não indicam uma nova execução completa neste computador.

## Testes executados com sucesso

- Compilação de produção da interface React pelo Vite.
- Verificação de sintaxe dos arquivos PHP da aplicação.
- Migração e carga inicial em banco SQLite isolado.
- Login, sessão, consulta do usuário e logout.
- Acesso anônimo negado e mutação sem CSRF rejeitada.
- Participante bloqueado no painel administrativo e no download de documentos pessoais.
- Cadastro com CPF inválido rejeitado e tentativa de escolher papel administrativo ignorada.
- Edição do perfil exige a senha atual.
- Consulta do catálogo, números e categorias.
- Reserva de vários números, rejeição de duplicidade, confirmação e rejeição de confirmação repetida.
- Favoritos, avaliações de participante confirmado, denúncias e resposta administrativa.
- Criação, envio, aprovação, pausa, retomada e cancelamento de campanha.
- Geração da quantidade correta de números após aprovação.
- Bloqueio de reserva pelo proprietário e em campanha pausada.
- Recuperação de senha em log, rejeição de token inválido e bloqueio de reutilização.
- Agendamento de liberação de reservas identificado pelo comando schedule:list.

## Limitações registradas na entrega original

- A conexão local com MySQL foi bloqueada pelo ambiente com erro 10013. Os testes por kernel usaram SQLite. Bloqueios concorrentes e a migração em MySQL ainda precisam de execução no ambiente final.
- O navegador integrado não conseguiu acessar o servidor local. A interface foi compilada, mas a inspeção visual e a navegação ponta a ponta ficaram pendentes.
- O envio SMTP externo depende da configuração do usuário. A recuperação foi testada com transporte de e-mail em log.
- A revisão manual de um documento real e upload de fotos pela interface precisam de conferência no ambiente final.

## Conferência antes da apresentação

1. Faça a instalação descrita em LEIA-ME.md com MySQL e confirme as três contas geradas.
2. Execute o roteiro de uso completo, incluindo documento e fotos.
3. Use duas sessões distintas para tentar reservar o mesmo número. Uma solicitação deve ser aceita e a outra deve receber conflito.
4. Aguarde o vencimento de uma reserva e confira liberação dos números e notificação.
5. Teste a recuperação de senha e confirme que uma sessão antiga perde acesso.
6. Confira a interface em tela pequena e a navegação por teclado.

Essas pendências representam os limites de validação desta entrega. Os resultados acima não são uma certificação de ausência de erros.
# Docker completo — 03/12/2026

- Construídas as imagens de PHP 8.4 e Node 22; Compose validado e os serviços backend, frontend, scheduler e MySQL iniciados.
- Volume MySQL existente preservado; conferido migrate:status sem aplicar migrations ou seeders no banco da aplicação.
- Frontend HTTP 200 e API protegida HTTP 401 sem Bearer pelo proxy do Vite.
- Dentro dos containers: npm run check e npm run build passaram; php tests/catalog_pagination.php e php tests/token_authentication.php passaram em SQLite isolado. A suíte de tokens inclui aplicação, permissões e auditoria.
- As expectativas dos testes foram atualizadas para as doze campanhas de demonstração; as datas de encerramento dos testes usam America/Sao_Paulo, como as regras do sorteio.

## Exceções de negócio — 04/12/2026

Services passaram a lançar exceções independentes de HTTP; o tratamento em bootstrap/app.php preserva status e mensagens JSON. Passaram tests/token_authentication.php e tests/business_exceptions.php em containers temporários com SQLite isolado. O worker de concorrência foi adaptado e a suíte específica incluída no runner MySQL; concorrência MySQL não foi executada nesta alteração. Banco da aplicação preservado e site principal mantido desligado.

## Ponta a ponta — 04/12/2026

Executado npm run test:e2e no Edge headless com MySQL e storage temporários. Duas execuções passaram; a segunda ampliou a cobertura para paginação (seis campanhas por página, páginas distintas e pesquisa reiniciando a página), arrastar e soltar foto com persistência e salvamento de categoria sem desmontar o campo. Também passaram login Bearer, reserva/confirmação, sorteio, criação/edição/aprovação/cancelamento, auditoria global e individual, cadastro, documentos, aprovação de organizador e viewport móvel. Nenhum erro JavaScript. Artefatos da execução ampliada: frontend/test-results/bilhete_browser_test_7fe7a268093ba165. O runner removeu os bancos temporários e encerrou seus servidores; banco bilhete preservado.

## Exceções padrão — 04/12/2026

A pedido do usuário, removidas as classes próprias de app/Exceptions e o conversor HTTP personalizado. Services usam HttpException do Symfony integrada ao tratamento padrão do Laravel, preservando status e mensagens. Passaram tests/http_exceptions.php e tests/token_authentication.php em SQLite isolado dentro de containers temporários. O teste específico substituiu business_exceptions.php no runner MySQL. Site e banco da aplicação preservados.
