const clubDirectory = document.querySelector('#club-directory');
const directoryStatus = document.querySelector('#directory-status');
const clubProfilesByWard = {
  'Kiirua/Naari': [
    {
      name: 'De Dart Club (DDC)',
      venue: 'Kiirua',
      members: '28',
      tournaments: '6',
      wins: '4',
      captain: 'Eric Kirimi',
      contact: '0720 040 469',
    },
  ],
};

function createTextElement(tagName, className, text) {
  const element = document.createElement(tagName);
  element.className = className;
  element.textContent = text;
  return element;
}

function createClubPreview(previewIndex, details) {
  const club = details || {};
  const profileFields = [
    ['Club name', club.name || `Club ${previewIndex + 1} - To be confirmed`],
    ['Club venue', club.venue || 'To be confirmed'],
    ['Number of members', club.members || 'To be confirmed'],
    ['Tournaments held', club.tournaments || 'To be confirmed'],
    ['Wins', club.wins || 'To be confirmed'],
    ['Captain name', club.captain || 'To be confirmed'],
    ['Captain contact', club.contact || 'To be confirmed'],
  ];
  const preview = document.createElement('section');
  preview.className = 'club-slide';
  preview.setAttribute('aria-label', `Club preview ${previewIndex + 1} of 3`);
  preview.hidden = previewIndex !== 0;

  const heading = createTextElement('h3', 'club-slide-title', `Club preview ${previewIndex + 1}`);
  const logo = createTextElement('div', 'club-logo-placeholder', 'LOGO');
  logo.setAttribute('aria-hidden', 'true');
  const logoCaption = createTextElement('p', 'club-logo-caption', 'Club logo to be confirmed');
  const profile = document.createElement('dl');
  profile.className = 'club-profile-details';

  profileFields.forEach(([label, value]) => {
    const field = document.createElement('div');
    const term = createTextElement('dt', '', label);
    const detail = createTextElement('dd', '', value);
    field.append(term, detail);
    profile.append(field);
  });

  const logoBlock = document.createElement('div');
  logoBlock.className = 'club-logo-block';
  logoBlock.append(logo, logoCaption);
  preview.append(heading, logoBlock, profile);
  return preview;
}

if (clubDirectory && directoryStatus) {
  const cards = clubDirectory.querySelectorAll('.club-card');

  cards.forEach((card) => {
    const slider = card.querySelector('.club-slider');
    if (!slider) return;

    const wardName = card.querySelector('h2').textContent;
    const wardProfiles = clubProfilesByWard[wardName] || [];
    const slides = Array.from({ length: 3 }, (_, index) => createClubPreview(index, wardProfiles[index]));
    const controls = document.createElement('div');
    controls.className = 'club-slider-controls';

    const previousButton = createTextElement('button', 'club-slider-arrow', 'Previous');
    previousButton.type = 'button';
    previousButton.setAttribute('aria-label', `Previous club preview for ${wardName}`);
    const count = createTextElement('span', 'club-slider-count', '1 / 3');
    count.setAttribute('aria-live', 'polite');
    count.setAttribute('aria-atomic', 'true');
    const nextButton = createTextElement('button', 'club-slider-arrow', 'Next');
    nextButton.type = 'button';
    nextButton.setAttribute('aria-label', `Next club preview for ${wardName}`);

    const indicators = document.createElement('div');
    indicators.className = 'club-slider-indicators';
    indicators.setAttribute('role', 'group');
    indicators.setAttribute('aria-label', `Choose a club preview for ${wardName}`);

    const indicatorButtons = slides.map((slide, index) => {
      const indicator = createTextElement('button', 'club-slider-indicator', '');
      indicator.type = 'button';
      indicator.setAttribute('aria-label', `Show club preview ${index + 1} for ${wardName}`);
      indicator.setAttribute('aria-pressed', index === 0 ? 'true' : 'false');
      indicator.addEventListener('click', () => showSlide(index));
      indicators.append(indicator);
      return indicator;
    });

    let activeSlide = 0;
    function showSlide(index) {
      activeSlide = (index + slides.length) % slides.length;
      slides.forEach((slide, slideIndex) => {
        slide.hidden = slideIndex !== activeSlide;
        indicatorButtons[slideIndex].setAttribute('aria-pressed', slideIndex === activeSlide ? 'true' : 'false');
      });
      count.textContent = `${activeSlide + 1} / ${slides.length}`;
    }

    previousButton.addEventListener('click', () => showSlide(activeSlide - 1));
    nextButton.addEventListener('click', () => showSlide(activeSlide + 1));
    controls.append(previousButton, count, nextButton);
    slider.append(...slides, controls, indicators);
    slider.setAttribute('aria-label', `Club previews for ${wardName}`);
  });

  directoryStatus.textContent = `${cards.length} wards listed with three club previews each. Other profile details are awaiting confirmation.`;
}
