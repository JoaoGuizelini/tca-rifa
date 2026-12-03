<script>
  import { useData } from '../lib/data.svelte.js';
  import Wait from './Wait.svelte';

  let { recordEntity = '', recordId = null } = $props();
  let recordMode = $derived(Boolean(recordEntity && recordId));
  let entity = $state('');
  let event = $state('');
  let entityId = $state('');
  let page = $state(1);
  const entities = {
    campaign: 'Campanha',
    category: 'Categoria',
    organizer: 'Organizador',
    reservation: 'Reserva',
    user: 'Usuário',
  };
  const events = {
    created: 'Criação',
    updated: 'Alteração',
    deleted: 'Exclusão',
    restored: 'Restauração',
  };
  const resource = useData(
    () =>
      'admin/auditoria?' +
      new URLSearchParams({
        entity: recordMode ? recordEntity : entity,
        event,
        ...(recordMode
          ? { record: '1', entity_id: String(recordId) }
          : entityId
            ? { entity_id: String(entityId) }
            : {}),
        page: String(page),
      }),
  );
</script>

<h2>{recordMode ? 'Histórico do registro' : 'Auditoria'}</h2>
<p>Histórico de alterações, com responsável, data e valores anteriores e novos.</p>
<div class="filters">
  {#if !recordMode}
    <label>
      Tipo de registro
      <select aria-label="Tipo de registro" bind:value={entity} onchange={() => (page = 1)}>
        <option value="">Todos</option>
        {#each Object.entries(entities) as [value, label]}
          <option {value}>{label}</option>
        {/each}
      </select>
    </label>
  {/if}
  <label>
    Evento
    <select aria-label="Evento" bind:value={event} onchange={() => (page = 1)}>
      <option value="">Todos</option>
      {#each Object.entries(events) as [value, label]}
        <option {value}>{label}</option>
      {/each}
    </select>
  </label>
  {#if !recordMode}
    <label>
      ID do registro
      <input
        aria-label="ID do registro"
        type="number"
        min="1"
        bind:value={entityId}
        oninput={() => (page = 1)}
      />
    </label>
  {/if}
</div>
{#if !resource.data}
  <Wait {resource} />
{:else}
  <p>{resource.data.total} registro(s)</p>
  {#each resource.data.data as audit (audit.id)}
    <article>
      <small>
        {new Date(audit.created_at).toLocaleString('pt-BR')} · {events[audit.event] || audit.event}
      </small>
      <h3>{entities[audit.entity] || audit.entity} #{audit.entity_id}</h3>
      <p>
        Responsável: {audit.actor
          ? audit.actor.name + ' (#' + audit.actor.id + ')'
          : 'Sistema / sem sessão autenticada'}
      </p>
      <details>
        <summary>Ver alterações</summary>
        <h4>Antes</h4>
        <pre>{JSON.stringify(audit.old_values, null, 2)}</pre>
        <h4>Depois</h4>
        <pre>{JSON.stringify(audit.new_values, null, 2)}</pre>
      </details>
    </article>
  {:else}
    <p>Nenhuma alteração encontrada.</p>
  {/each}
  <div class="links">
    <button class="secondary" disabled={page <= 1} onclick={() => page--}>Anterior</button>
    <span>Página {resource.data.current_page} de {resource.data.last_page}</span>
    <button class="secondary" disabled={page >= resource.data.last_page} onclick={() => page++}>
      Próxima
    </button>
  </div>
{/if}

<style>
  pre {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
</style>
