<script>
  import AuditLog from './AuditLog.svelte';

  let { entity, id } = $props();
  let open = $state(false);
</script>

<div class="record-history">
  <button class="secondary" type="button" aria-expanded={open} onclick={() => (open = !open)}>
    {open ? 'Fechar histórico' : 'Ver histórico'}
  </button>
  {#if open}
    <AuditLog recordEntity={entity} recordId={id} />
  {/if}
</div>
