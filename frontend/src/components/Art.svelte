<script>
  import { photos, asset } from '../api.js';
  let { campaign } = $props();
  let source = $derived(photos(campaign)[0]);
  let image = $state('');
  $effect(() => {
    let active = true;
    let objectUrl;
    image = '';
    if (source?.startsWith('/api/fotos/')) {
      asset(source.slice('/api/'.length))
        .then((blob) => {
          if (active) image = objectUrl = URL.createObjectURL(blob);
        })
        .catch(() => {});
    } else image = source || '';
    return () => {
      active = false;
      if (objectUrl) URL.revokeObjectURL(objectUrl);
    };
  });
</script>

{#if image}
  <img class="art" src={image} alt={campaign.prize} />
{:else}
  <div class="art placeholder">{campaign.prize}</div>
{/if}
