<script>
  let files = $state();
  let error = $state('');

  function validate(candidate) {
    error = '';
    if (!candidate?.length) return true;
    if (candidate.length !== 1) error = 'Envie somente uma foto por campanha.';
    else if (!['image/png', 'image/jpeg', 'image/webp'].includes(candidate[0].type))
      error = 'Escolha uma imagem PNG, JPG ou WebP.';
    else if (candidate[0].size > 4 * 1024 * 1024)
      error = 'A foto deve ter no máximo 4 MB.';
    return !error;
  }

  function drop(event) {
    event.preventDefault();
    const candidate = event.dataTransfer.files;
    if (validate(candidate) && candidate.length) files = candidate;
  }
</script>

<label class="photo-drop" ondragover={(event) => event.preventDefault()} ondrop={drop}>
  Foto do prêmio (uma imagem)
  <span>Arraste a foto para cá ou escolha um arquivo. PNG, JPG ou WebP, até 4 MB.</span>
  <input
    type="file"
    name="photos[]"
    accept="image/png,image/jpeg,image/webp"
    bind:files
    onchange={() => {
      if (!validate(files)) files = undefined;
    }}
  />
  {#if files?.length}<span role="status">Selecionada: {files[0].name}</span>{/if}
</label>
{#if error}<p role="alert">{error}</p>{/if}

<style>
  .photo-drop {
    border: 2px dashed #a9b5a6;
    border-radius: 4px;
    padding: 1rem;
    cursor: pointer;
  }
  .photo-drop:focus-within {
    border-color: #1b483c;
  }
  span {
    font-size: 0.85rem;
    font-weight: 400;
  }
</style>
