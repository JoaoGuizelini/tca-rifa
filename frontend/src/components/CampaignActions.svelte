<script>
  import { api, money } from '../api.js';
  import Action from './Action.svelte';
  let { campaign, onEdit, onChange } = $props();
  let draft = $derived(['rascunho', 'rejeitada'].includes(campaign.status));
  let live = $derived(campaign.status === 'ativa');
  async function change(action, data = {}) {
    await api('estudio/campanhas/' + campaign.id + '/status', { action, ...data });
    onChange();
  }
</script>

<article>
  <small>{campaign.status} · {money(campaign.price)} por número</small>
  <h3><a href={'#/campanha/' + campaign.id}>{campaign.title}</a></h3>
  {#if campaign.reason}
    <p>{campaign.reason}</p>
  {/if}
  <div class="links">
    {#if draft}
      <button class="secondary" onclick={() => onEdit(campaign)}>Editar</button>
      <Action run={() => change('enviar')}>Enviar para aprovação</Action>
    {/if}
    {#if !['encerrada', 'cancelada'].includes(campaign.status)}
      <Action
        kind="secondary"
        run={() => {
          if (window.confirm('Cancelar esta campanha?')) return change('cancelar');
        }}
      >
        Cancelar
      </Action>
    {/if}
  </div>
  {#if live}
    <p>
      Após o fim da campanha, sorteie entre os números com participação confirmada. Cada número tem
      a mesma chance. O resultado é definitivo.
    </p>
    <Action
      run={() => {
        if (
          window.confirm(
            'Sortear o ganhador e encerrar a campanha? O resultado não poderá ser sorteado novamente.',
          )
        )
          return change('resultado');
      }}
    >
      Sortear ganhador
    </Action>
  {/if}
</article>
