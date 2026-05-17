const form = document.querySelector('#searchForm');
const results = document.querySelector('#results');
const statusBox = document.querySelector('#status');
const template = document.querySelector('#resultTemplate');

const artworkSizes = [300, 600, 1200, 3000];

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  const formData = new FormData(form);
  const params = new URLSearchParams();

  for (const [key, value] of formData.entries()) {
    if (String(value).trim() !== '') {
      params.set(key, String(value).trim());
    }
  }

  params.set('action', 'search');

  results.innerHTML = '';
  setStatus('Searching...');

  try {
    const response = await fetch(`api.php?${params.toString()}`);
    const payload = await response.json();

    if (!response.ok || !payload.ok) {
      throw new Error(payload.error || 'Search failed.');
    }

    renderResults(payload.results || []);
  } catch (error) {
    setStatus(error.message || 'Something went wrong.');
  }
});

function renderResults(items) {
  results.innerHTML = '';

  const withArtwork = items.filter((item) => item.artworkUrl100 || item.artworkUrl60 || item.artworkUrl30);

  if (withArtwork.length === 0) {
    setStatus('No artwork found. Try another search term, country, media type, or entity.');
    return;
  }

  setStatus(`${withArtwork.length} result${withArtwork.length === 1 ? '' : 's'} found.`);

  for (const item of withArtwork) {
    const node = template.content.cloneNode(true);
    const title = node.querySelector('.title');
    const meta = node.querySelector('.meta');
    const kind = node.querySelector('.kind');
    const image = node.querySelector('.art');
    const links = node.querySelector('.links');

    const artwork = item.artworkUrl100 || item.artworkUrl60 || item.artworkUrl30;
    const preview = makeArtworkUrl(artwork, 600);
    const itemTitle = item.collectionName || item.trackName || item.artistName || 'Untitled';
    const creator = item.artistName || 'Unknown artist';
    const year = item.releaseDate ? new Date(item.releaseDate).getFullYear() : '';

    title.textContent = itemTitle;
    meta.textContent = [creator, year].filter(Boolean).join(' • ');
    kind.textContent = [item.wrapperType, item.kind, item.primaryGenreName].filter(Boolean).join(' • ');
    image.src = preview;
    image.alt = `${itemTitle} artwork`;

    for (const size of artworkSizes) {
      const url = makeArtworkUrl(artwork, size);
      const link = document.createElement('a');
      link.className = 'art-link';
      link.href = url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = `${size}px`;
      links.appendChild(link);
    }

    const copyButton = document.createElement('button');
    copyButton.type = 'button';
    copyButton.className = 'copy-link';
    copyButton.textContent = 'Copy 3000px';
    copyButton.addEventListener('click', async () => {
      const url = makeArtworkUrl(artwork, 3000);
      await navigator.clipboard.writeText(url);
      copyButton.textContent = 'Copied';
      setTimeout(() => {
        copyButton.textContent = 'Copy 3000px';
      }, 1200);
    });
    links.appendChild(copyButton);

    results.appendChild(node);
  }
}

function makeArtworkUrl(url, size) {
  if (!url) return '';

  let nextUrl = String(url);
  nextUrl = nextUrl.replace(/\d+x\d+bb\.(jpg|jpeg|png|webp)$/i, `${size}x${size}bb.$1`);
  nextUrl = nextUrl.replace(/\d+x\d+-999\.(jpg|jpeg|png|webp)$/i, `${size}x${size}-999.$1`);
  nextUrl = nextUrl.replace(/\d+x\d+sr\.(jpg|jpeg|png|webp)$/i, `${size}x${size}sr.$1`);
  return nextUrl;
}

function setStatus(message) {
  statusBox.textContent = message;
}
