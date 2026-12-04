# Arquitetura do Bilhete

O Bilhete utiliza Svelte 5, Laravel e MySQL. A organização do back-end segue o laravel-base.zip fornecido pelo usuário: Controller -> Service -> Repository -> Model, com injeção de dependências pelo construtor, Requests e Policies. Os requisitos do PDF continuam preservados.

## Escopo atual

O sistema mantém cadastro, login/logout, perfil de consulta, papéis e permissões, catálogo, categorias, perfis de organizador, verificação de identidade, criação e aprovação de campanhas, uma foto por campanha, reservas, confirmação, expiração, sorteio automático do ganhador, suspensão e reativação de contas.

Por solicitação do usuário em 15/11/2026, foram retirados favoritos, avaliações, denúncias, destaque, galeria múltipla, notificações internas e atividades/auditoria. As classes, endpoints, controles e tabelas desses módulos foram removidos. Em 01/12/2026, o usuário solicitou novamente auditoria, seguindo o ZIP: agora existe o módulo Audit, sem restaurar activities ou notificações internas. Os logs operacionais do Laravel permanecem disponíveis.

## Front-end

O Compose executa MySQL, backend PHP, frontend Vite e scheduler em containers. O frontend usa `API_TARGET=http://backend:8000`; o backend e o scheduler usam o host interno `mysql`. Código e storage permanecem em bind mounts locais; dependências Linux ficam em volumes próprios. O volume existente bilhete-data é preservado. Migrations e seeders não são executados automaticamente.

- frontend/src/main.js monta App.svelte, responsável pelo usuário autenticado e navegação por hash.
- Shell.svelte apresenta menu, rodapé e a página correspondente à rota. A chave da rota reinicia o estado da página ao navegar.
- src/pages possui Auth (login e cadastro), Market, Detail, Area, Organizer, Profile, Studio e Admin. São nove telas considerando os modos de Auth.
- src/components concentra Field, Form, Action, Heading, Wait, Art, Cards, CampaignForm, CampaignActions e DecisionForm.
- Estado usa $state; valores derivados usam $derived; consultas usam $effect em src/lib/data.svelte.js. Respostas obsoletas são ignoradas quando a consulta muda ou a página é desmontada.
- api.js envia Authorization: Bearer com o token do sessionStorage da aba e credentials omit, serializa JSON ou FormData e traduz erros da API. Fotos privadas usam fetch autenticado e blob URLs; documentos usam downloadFile com Bearer. Tokens não aparecem em URLs ou cookies.
- Minha área mostra reservas, participações e resultados. A administração possui Campanhas, Organizadores, Usuários, Categorias e Auditoria.
- A foto do prêmio é opcional e única. O campo multipart permanece photos[] e o JSON photos continua sendo um array de zero ou um item. Não existe seleção múltipla no formulário; Requests e Service rejeitam mais de uma imagem.
- Autorizações são executadas no Laravel; o menu por papel apenas organiza a interface.

Na pasta frontend: npm install, npm run check, npm run build e npm run dev. O endereço de desenvolvimento é http://localhost:5173, com proxy /api para o Laravel na porta 8000. Não há React nem JSX na aplicação atual.

## Módulos do back-end

As rotas HTTP são carregadas por `routes/web.php`: `auth.php` reúne cadastro, login e logout; `api.php` contém as ações autenticadas da aplicação; `admin.php` reúne administração e auditoria. `console.php` mantém comandos e agendamentos. Por solicitação explícita de 03/12/2026, todos os arquivos HTTP agora herdam o grupo api stateless, registrado uma única vez pelo callback using em bootstrap/app.php. O prefixo /api é aplicado uma vez em web.php; api.php e admin.php herdam auth:sanctum, access e permission, e admin.php recebe também /admin. Não registrar api.php em duplicidade.

Os oito controllers da API ficam em `app/Http/Controllers/Api`, com namespace `App\Http\Controllers\Api`, seguindo a organização do exemplo. A classe base `Controller` permanece em `app/Http/Controllers`. As rotas importam os controllers pelo novo namespace, preservando URLs, nomes e middlewares.

| Módulo | Controller | Service | Repositories e Models |
| --- | --- | --- | --- |
| Cadastro, acesso e consulta de perfil | AccountController | AccountService | UserRepository / User; TokenRepository / Sanctum PersonalAccessToken |
| Catálogo e campanhas | CampaignController | CampaignService | CampaignRepository / Campaign; TicketRepository / Ticket |
| Reservas e confirmação | ReservationController | ReservationService | ReservationRepository / Reservation; Campaign e Ticket |
| Organizador e identidade | OrganizerController | OrganizerService | OrganizerRepository / Organizer; User e Campaign |
| Minha área e estúdio | AreaController | AreaService | Coordena os Services de reserva, campanha e organizador |
| Aprovação e suspensão | AdminController | AdminService | User, Organizer, Campaign e Ticket |
| Categorias | CategoryController | CategoryService | CategoryRepository / Category |
| Papéis | Consultados pelo back-end | RoleService | RoleRepository / Role |
| Permissões | Middleware e Policies | PermissionService | PermissionRepository / Permission; Resource |
| Auditoria | AuditController | AuditService | AuditRepository / Audit |

Controllers recebem dados validados e retornam respostas HTTP. Services aplicam regras e delimitam transações; não recebem Request nem devolvem Response. Repositories fazem as consultas e gravações com Eloquent ou Query Builder iniciado pelos Models. Models definem atributos, casts e relacionamentos.

Por solicitação do usuário, Services usam HttpException do Symfony, já tratada pelo Laravel, para erros 404, 403, 409 e 422. Não existem classes personalizadas nem pasta app/Exceptions. O tratamento padrão do Laravel mantém mensagens e respostas JSON, sem conversor próprio em bootstrap/app.php. Policies/Gates e validação continuam com seus mecanismos próprios. O teste tests/http_exceptions.php verifica chamadas diretas aos Services e o contrato HTTP; o runner MySQL também o inclui.

BaseService preserva all, allPaginate, find, store, update e remove. BaseRepository preserva list, listPaginate, find, store, update e remove, além de query. getRepository e getModel são os métodos protegidos implementados pelas subclasses. Operações específicas de campanhas e reservas usam métodos próprios, sem expor CRUD que contorne regras de domínio. remove retorna bool, acompanhando o delete do Eloquent.

## Papéis e permissões

users.role_id referencia roles.id. User.role() é belongsTo(Role), e Role possui users(), resource() e permissions(). O cadastro recebe participante; aprovação de identidade atribui organizador. role_id não é editável por cadastro ou perfil. A API apresenta role como nome e role_id como identificador; em PHP user->role é o Model relacionado.

Resource descreve uma ação; Permission associa role_id a resource_id por chave primária composta. Permission possui role() e resource(), e Resource.role() e Role.resource() são belongsToMany.

PermissionService fornece getPermissions(role_id), loadPermissions(role_id) e isAuthorized(resource, user), como no exemplo do ZIP. Os dois primeiros devolvem um mapa atualizado de nomes para true; não guardam uma decisão de autorização na sessão. isAuthorized consulta o papel atual do usuário e as associações no banco, verificando suspensão. Revogações e mudanças de papel não dependem de novo login para serem reconhecidas pelo servidor.

As 23 rotas de domínio protegidas possuem nome e middlewares auth:sanctum, access e permission. O recurso adicional campaign.viewPrivate controla análise de rascunhos de terceiros. Recursos ausentes, não nomeados ou sem associação são negados. Login e cadastro são públicos com throttle; logout exige token válido, mas dispensa grants e suspensão para permitir revogar o próprio acesso. /api/csrf foi removida. Há 26 rotas HTTP /api ao todo.

config/permissions.php define apenas os grants iniciais: 24 recursos e 42 associações, sendo 11 para participante, 13 para organizador e 18 para administrador. Runtime consulta o banco. PermissionSeeder não duplica registros, mas reaplica os grants padrão se executado, inclusive os que foram revogados. Não há tela para editar permissões.

Policies complementam o acesso com regras de propriedade e visibilidade. Permissão de editar campanha não autoriza editar a de outra pessoa; confirmar reserva exige que ela pertença ao usuário. Uma conta administrativa continua protegida contra suspensão por regra de domínio.

## Regras principais

Os Requests usam as traduções compartilhadas de `lang/pt_BR/validation.php`, com nomes legíveis para os campos, e mensagens específicas em messages() quando a operação exige contexto (cadastro, campanhas, reservas, documentos e auditoria). CategoryRequest também herda BaseRequest. `lang/pt_BR.json` traduz o resumo de múltiplos erros do Laravel. Preservar as chaves JSON em errors, os códigos HTTP e as regras de validação/normalização; não converter textos para maiúsculas apenas para reproduzir o ZIP. Os limites exibidos nas mensagens devem acompanhar os limites das regras.

- Autenticação usa Sanctum com Bearer tokens, hash de senha e token armazenado como hash no banco. Cookies e sessões web não autenticam a API. Cadastro e login são mantidos; edição de perfil e recuperação/redefinição foram removidas. User mantém Notifiable e agora também HasApiTokens.
- Campanhas passam por rascunho, pendente, ativa, rejeitada, cancelada ou encerrada, conforme transições permitidas. Os números são gerados na aprovação.
- Até 50 números por reserva; valores são armazenados em centavos. A confirmação é acadêmica e não processa pagamento.
- Reservas duram 15 minutos. A criação, confirmação e expiração preservam transações e a ordem de bloqueio: campanha antes de reservas/números. A disputa concorrente aceita somente uma reserva para o mesmo número.
- A expiração libera números sem enviar notificações. O comando reservas:expirar e o schedule a cada minuto permanecem; a API também libera reservas vencidas nas consultas relevantes.
- Cancelamento exige ausência de reservas vigentes e participações confirmadas. Após o período, o organizador aciona resultado sem informar winner. CampaignService obtém de TicketRepository apenas os números com reserva confirmada e seleciona um índice uniforme com random_int. O vencedor é persistido junto ao status encerrada na mesma transação, com bloqueio da campanha, impedindo um segundo sorteio. Sem números elegíveis, retorna 422 e preserva o estado. CampaignStatusRequest rejeita winner informado pelo cliente. O sorteio é acionado pelo botão no Estúdio; não existe agendamento automático.
- Documentos são privados e passam por autorização antes do download. A identidade é aprovada manualmente. Arquivos recém-enviados são removidos se a operação falhar.
- Exclusão de categoria em uso continua bloqueada. Categorias e papéis não possuem CRUD público que ignore permissões.

## Banco e atualização

Os dados de demonstração ficam em UserSeeder, OrganizerSeeder, CategorySeeder, CampaignSeeder e TicketSeeder. DatabaseSeeder coordena a execução em ordem de dependência, dentro de uma transação, e preserva os dados de demonstração quando já existem usuários. RoleSeeder, ResourceSeeder e PermissionSeeder mantêm a inicialização de papéis e permissões.

O schema final possui onze tabelas de domínio/infraestrutura, além de migrations: users, roles, resources, permissions, organizers, categories, campaigns, reservations, tickets, audits e personal_access_tokens.

As migrations antigas foram mantidas como histórico para atualizar instalações anteriores. As oito migrations 2026_11_15_100000 a 100007 removem as cinco tabelas opcionais, o campo featured de campaigns, as fotos além da primeira e os quatro recursos/permissões removidos. Cada arquivo modifica sua tabela correspondente. Permissões principais não são recriadas nem alteradas durante essa limpeza.

Antes de atualizar, faça backup do banco. Depois execute php artisan migrate na pasta backend. Em instalação nova, execute php artisan migrate --seed. O rollback dessas oito migrations restaura estruturas vazias, featured=false e os grants antigos padrão; não recupera os registros opcionais, destaques ou fotos excedentes. Para recuperar dados removidos é necessário o backup e uma versão de código compatível.

As quatro migrations de 20/11/2026 removem password_reset_tokens, convertem pausada em ativa e removem apenas profile.update e seus grants. Não reaplicam grants revogados. O rollback recria tokens vazios e o recurso/grants padrão, sem restaurar tokens anteriores ou pausar campanhas novamente. Perfil é somente para consulta; pausa/retomada são rejeitadas pela API.

## Auditoria conforme o ZIP

### Autenticação Sanctum com tokens — 03/12/2026

laravel/sanctum 4.5.0 é instalado via Composer e registrado em bootstrap/providers.php. User usa HasApiTokens; a migration 2026_12_03_000000 cria personal_access_tokens. AccountService valida credenciais com Hash e UserRepository, sem abrir sessão web, e delega emissão/revogação a TokenRepository. Cadastro e emissão do primeiro token ocorrem na mesma transação. O device_name é opcional, limitado a 100 caracteres e enviado como Bilhete Svelte pela interface.

Login e cadastro retornam `{token, token_type, expires_at, user}`; /eu continua retornando apenas o usuário. Tokens expiram em oito horas e têm seu hash persistido. O frontend guarda o token em sessionStorage por aba, preserva-o ao recarregar e remove-o no logout/401. Logout revoga somente o token atual. Outros tokens emitidos não são revogados por esse logout.

config/sanctum.php tem guard e stateful vazios; não existe fallback para cookies. As abilities * do token não substituem PermissionService, nem as regras de propriedade/status das Policies. Suspensão, papel e grants atuais são consultados em cada acesso. Audit resolve responsáveis pelo guard sanctum e não grava tokens; cadastros sem token e tarefas automáticas ficam com actor nulo. O comando nativo sanctum:prune-expired é agendado diariamente para limpar tokens expirados há mais de 24 horas.

Aplicar a migration após backup com php artisan migrate, sem seed. Não há alteração de grants: continuam 24 recursos e 42 permissões padrão. Sessões antigas não são aceitas e exigem novo login. O rollback dessa migration elimina os tokens, preservando usuários e demais entidades. Testar php tests/token_authentication.php; a suíte MySQL também o inclui. As suítes legadas agora usam tokens reais e o rollback de auditoria seleciona explicitamente suas migrations para não remover a tabela de tokens.

Usa owen-it/laravel-auditing 14.0.7 (compatível com Laravel 13), o mesmo pacote e a mesma estrutura do exemplo: Models implementam o contrato Auditable, usam o trait Auditable e oferecem audits(). App\Models\Audit estende o Model do pacote. O provider está registrado em bootstrap/providers.php; config/audit.php usa driver database, sem fila e sem retenção automática.

Campaign, Category, Organizer, Reservation e User são auditados nos eventos created, updated, deleted e restored aplicáveis. Os campos são limitados por auditInclude. São armazenados responsável autenticado, entidade/ID, evento, data e valores anteriores/novos, além de IP, user agent e URL sem query string. Senhas, tokens, CPF, telefone, e-mail e documentos são excluídos. Alterações só em campos excluídos não criam registros vazios. Login/logout não são eventos de alteração de entidade e não geram registros próprios.

Consultas e gravações permanecem nos Repositories. Operações antes feitas por update em massa passaram a salvar Models para disparar os eventos; Services preservam transações. O comando reservas:expirar habilita auditoria de console temporariamente; operações de console em geral e seeders não geram histórico. Eventos sem autenticação (cadastro e tarefas automáticas) têm responsável nulo. Tickets individuais e dados fictícios inseridos por Query Builder não são auditados; reservas registram seus números.

GET /api/admin/auditoria usa o recurso audit.index, concedido inicialmente apenas ao administrador e revogável no banco. AuditController -> AuditService -> AuditRepository -> Audit mantém validação, autorização e paginação de 20 itens, com filtros por entidade, ID e evento. A aba Auditoria do painel exibe registros sem permitir editar ou apagar o histórico.

As três migrations de 01/12 criam audits, audit.index e seu grant administrativo, sem reaplicar grants anteriores. Fazer backup e executar php artisan migrate sem seed em instalações existentes. O rollback dessas migrations elimina o histórico novo; não altera dados das entidades. Não existe preenchimento retroativo para mudanças anteriores à instalação.

## Verificação

### Histórico individual com audit($id)

BaseRepository oferece `audit($id, $filters = [])`, que localiza o Model pelo seu identificador e consulta a relação audits() do pacote, com responsável, ordenação e paginação de 20 itens. BaseService delega o mesmo método ao Repository, conforme o ZIP. Os valores mantêm seus tipos; não são convertidos indiscriminadamente para strings.

O modo individual usa a rota existente `GET /api/admin/auditoria?record=1&entity=campaign&entity_id=1`, sem novos recursos ou grants. AuditRequest exige entidade e ID nesse modo. AuditController chama AuditService.audit(), que verifica audit.index e delega a AuditRepository; este seleciona o Repository da entidade numa lista fixa e usa o método herdado de BaseRepository. A serialização é a mesma da consulta global. O método genérico não cria novos endpoints CRUD para Services com regras próprias.

Os botões Ver histórico ficam na página da campanha para administradores e nos registros de campanhas, organizadores, usuários e categorias do painel. RecordHistory só monta AuditLog ao abrir, evitando consultas antecipadas; entidade e ID ficam fixos e continuam disponíveis filtro por evento e paginação. Os papéis exibidos pela interface não substituem a autorização na API.

Registros existentes sem alterações auditadas retornam histórico vazio; IDs inexistentes retornam 404 no modo individual. O histórico de registros excluídos continua disponível pelos filtros da consulta global, preservando o comportamento anterior. Nenhuma migration é necessária.

Na pasta backend:

- php tests/permission_architecture.php: suíte funcional e autorização em SQLite isolado.
- php tests/audit_architecture.php: eventos, responsável, campos privados, rollback, consulta, filtros, paginação e revogação; inclui a suíte funcional e de permissões.
- php tests/token_authentication.php: Bearer real, hash/expiração/revogação, logout por dispositivo, bloqueio de cookies, suspensão e autorização dinâmica.
- php tests/role_migration.php: conversão e rollback de Role.
- php tests/simplification_migration.php: atualização com registros legados, preservação de dados principais, foto única, rollback estrutural e reaplicação em SQLite.
- php -d extension=pdo_mysql tests/mysql_architecture.php: suíte funcional, permissões e concorrência em schema MySQL descartável.
- php -d extension=pdo_mysql tests/mysql_architecture.php simplification: o cenário de atualização em MySQL isolado.

Os testes de API agora usam tokens reais em Authorization, sem simular usuários por sessão. O teste de navegador cobre o armazenamento por aba, recarregamento, logout/revogação, fotos e documentos autenticados. Cookies sozinhos são rejeitados. Não existe mais handshake CSRF, pois a autenticação Bearer não usa credenciais ambientais de cookies.

Na pasta frontend, npm run test:e2e usa Edge, PHP e MySQL do Compose. Cria banco bilhete_browser_test_*, armazenamento e servidores nas portas 8001 e 5174; remove o banco e encerra os servidores ao terminar. Cobre o fluxo principal, foto única, ausência dos controles retirados, documentos e perfis distintos. Artefatos ficam em frontend/test-results, fora do versionamento. Não altera o banco bilhete nem inicia o site principal.

O runner MySQL usa por padrão a senha root do .env do Compose. Outros ambientes podem fornecer BILHETE_TEST_MYSQL_USERNAME, BILHETE_TEST_MYSQL_PASSWORD, BILHETE_TEST_MYSQL_HOST e BILHETE_TEST_MYSQL_PORT. Uma auditoria completa de acessibilidade permanece fora dessa validação.
