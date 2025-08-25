const rwjCard = document.getElementById('rwj-card');
const capitalHealthCard = document.getElementById('capital-health-card');
const rwjOptions = document.getElementById('rwj-options');
const capitalHealthOptions = document.getElementById('capital-health-options');
const checkinButton = document.getElementById('checkin-button');
let selectedHospital = null;
let selectedOption = null;

// Function to show options based on the selected hospital
function showOptions(hospital) {
  const previousSelection = selectedHospital;
  resetSelections();
  selectedHospital = hospital;

  rwjOptions.classList.add('hidden');
  capitalHealthOptions.classList.add('hidden');

  // Remove background from both cards
  rwjCard.classList.remove('hide-card-bg');
  capitalHealthCard.classList.remove('hide-card-bg');

  // Remove custom color classes from all options
  document.querySelectorAll('.option').forEach(option => {
    option.classList.remove('rwj-option', 'capital-option');
  });

  if (hospital === 'rwj') {
    rwjOptions.classList.remove('hidden');
    rwjCard.classList.add('active', 'hide-card-bg');
    document.body.classList.add('rwj-background');
    document.body.classList.remove('capital-health-background');
    document.querySelector('#rwj-card .hospital-name').classList.add('fade-out');
    // Set RWJ option color
    document.querySelectorAll('#rwj-options .option').forEach(option => {
      option.classList.add('rwj-option');
    });
  } else if (hospital === 'capital-health') {
    capitalHealthOptions.classList.remove('hidden');
    capitalHealthCard.classList.add('active', 'hide-card-bg');
    document.body.classList.add('capital-health-background');
    document.body.classList.remove('rwj-background');
    document.querySelector('#capital-health-card .hospital-name').classList.add('fade-out');
    // Set Capital Health option color
    document.querySelectorAll('#capital-health-options .option').forEach(option => {
      option.classList.add('capital-option');
    });
  }

  checkinButton.classList.add('hidden');
}

// Function to reset selections
function resetSelections() {
 
  rwjCard.classList.remove('active');
  capitalHealthCard.classList.remove('active');
  

  const allOptions = document.querySelectorAll('.option');
  allOptions.forEach(option => {
    option.classList.remove('selected');
    option.style.backgroundColor = '#4CAF50';
  });
  
 
  const hospitalNames = document.querySelectorAll('.hospital-name');
  hospitalNames.forEach(name => {
    name.classList.remove('fade-out');
  });
}


function selectOption(hospital, optionId) {
  selectedOption = optionId;

  
  const options = document.querySelectorAll(`#${hospital}-options .option`);
  options.forEach(option => {
    option.classList.remove('selected');
    option.style.backgroundColor = '#4CAF50';
  });
  
 
  const selectedOptionElement = document.getElementById(`${hospital}-${optionId}`);
  selectedOptionElement.classList.add('selected');
  selectedOptionElement.style.backgroundColor = '#2e8b57';

  
  checkinButton.classList.remove('hidden');
  
  
  event.stopPropagation();
}

// Updated function to navigate to a single page with parameters
function navigateToPage() {
  if (selectedHospital && selectedOption) {
   
    sessionStorage.setItem('selectedHospital', selectedHospital);
    sessionStorage.setItem('selectedOption', selectedOption);
    
   
    window.location.href = 'hospital-view.php';
  } else {
    alert('Please select a hospital and an option.');
  }
}

// Hover effects for background images
rwjCard.addEventListener('mouseover', () => {
  if (!rwjCard.classList.contains('active')) {
    document.body.classList.add('rwj-background');
  }
});

rwjCard.addEventListener('mouseout', () => {
  if (!rwjCard.classList.contains('active')) {
    document.body.classList.remove('rwj-background');
  }
});

capitalHealthCard.addEventListener('mouseover', () => {
  if (!capitalHealthCard.classList.contains('active')) {
    document.body.classList.add('capital-health-background');
  }
});

capitalHealthCard.addEventListener('mouseout', () => {
  if (!capitalHealthCard.classList.contains('active')) {
    document.body.classList.remove('capital-health-background');
  }
});