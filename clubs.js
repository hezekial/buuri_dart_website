const clubDirectory = document.querySelector('#club-directory');
const directoryStatus = document.querySelector('#directory-status');

if (clubDirectory && directoryStatus) {
  fetch('api/clubs.php')
    .then(async (response) => {
      if (!response.ok) throw new Error('The club directory service is not available.');
      const clubs = await response.json();
      if (!Array.isArray(clubs)) throw new Error('The club directory returned an invalid response.');
      return clubs;
    })
    .then((clubs) => {
      if (clubs.length === 0) {
        directoryStatus.textContent = 'No active member clubs have been added yet.';
        return;
      }

      const cards = clubs.map((club, index) => {
        const card = document.createElement('article');
        card.className = 'club-card';

        const label = document.createElement('span');
        label.className = 'club-index';
        label.textContent = `MEMBER CLUB / ${String(index + 1).padStart(2, '0')}`;

        const emblem = document.createElement('div');
        emblem.className = 'club-emblem';
        emblem.setAttribute('aria-hidden', 'true');
        emblem.textContent = String(index + 1).padStart(2, '0');

        const name = document.createElement('h2');
        name.textContent = club.name;

        const location = document.createElement('p');
        location.className = 'club-location';
        location.textContent = club.location;

        const description = document.createElement('p');
        description.textContent = 'Member of Buuri Darts Association.';

        card.append(label, emblem, name, location, description);
        return card;
      });

      clubDirectory.replaceChildren(...cards);
      directoryStatus.textContent = `${clubs.length} member club${clubs.length === 1 ? '' : 's'} listed.`;
    })
    .catch(() => {
      directoryStatus.textContent = 'Showing editable placeholders. The live directory appears after the PHP/MySQL backend is configured.';
    });
}
