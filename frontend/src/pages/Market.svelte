<script>
  import { useData } from '../lib/data.svelte.js';
  import Heading from '../components/Heading.svelte';
  import Cards from '../components/Cards.svelte';
  import Wait from '../components/Wait.svelte';
  let { categories } = $props();
  let query = $state('');
  let category = $state('');
  let sort = $state('recentes');
  let page = $state(1);
  const resource = useData(
    () => 'campanhas?' + new URLSearchParams({ q: query, category, sort, page: String(page) }),
  );
  let list = $derived(resource.data?.data || []);
</script>

<Heading label="MARKETPLACE">Explore as campanhas</Heading>
<section>
  <h2>Todas as rifas</h2>
  <div class="filters">
    <input aria-label="Pesquisar campanha" placeholder="Pesquisar por nome…" bind:value={query} oninput={() => (page = 1)} />
    <select aria-label="Categoria" bind:value={category} onchange={() => (page = 1)}>
      <option value="">Todas as categorias</option>{#each categories as item (item.id)}<option
          value={String(item.id)}
        >
          {item.name}
        </option>{/each}
    </select>
    <select aria-label="Ordenação" bind:value={sort} onchange={() => (page = 1)}>
      <option value="recentes">Mais recentes</option><option value="popular">Mais populares</option>
    </select>
  </div>
  {#if resource.data}<Cards {list} />{:else}<Wait {resource} />{/if}
  {#if resource.data && resource.data.last_page > 1}
    <nav aria-label="Páginas de campanhas" class="filters">
      <button class="secondary" disabled={page <= 1} onclick={() => page--}>Anterior</button>
      <span role="status">Página {resource.data.current_page} de {resource.data.last_page}</span>
      <button class="secondary" disabled={page >= resource.data.last_page} onclick={() => page++}>Próxima</button>
    </nav>
  {/if}
</section>
