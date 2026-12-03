<script>
  let { label, children } = $props();
</script>

<header class="heading">
  <small>{label}</small>
  <h1>{@render children?.()}</h1>
</header>
