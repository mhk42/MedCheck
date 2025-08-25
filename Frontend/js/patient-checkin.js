// Severity assessment functionality
let selectedIssues = [];
let severityData = {};
let selectedSeverity = null;
let selectedIntensity = null;

function updateSeverityQuestions() {
    const severityQuestions = document.getElementById('severity-questions');
    severityQuestions.innerHTML = '';

    selectedIssues.forEach(issue => {
        const questionContainer = document.createElement('div');
        questionContainer.classList.add('mb-6');

        // Get the questions for this issue
        const questions = getIssueSpecificQuestions(issue);
        
        // Add issue title
        const issueTitle = document.createElement('h4');
        issueTitle.classList.add('text-lg', 'font-semibold', 'mb-3');
        issueTitle.textContent = `Questions for ${issue}:`;
        questionContainer.appendChild(issueTitle);

        // Add questions
        questions.forEach(question => {
            const questionDiv = document.createElement('div');
            questionDiv.classList.add('mb-4');

            const questionText = document.createElement('p');
            questionText.classList.add('mb-2', 'font-medium', 'text-gray-700');
            questionText.textContent = question.text;
            questionDiv.appendChild(questionText);

            // Create options container
            const optionsContainer = document.createElement('div');
            optionsContainer.classList.add('flex', 'flex-wrap', 'gap-3', 'mt-2');

            // Add radio options
            question.options.forEach(option => {
                const optionDiv = document.createElement('div');
                optionDiv.classList.add('flex', 'items-center', 'gap-2', 'p-2', 'rounded-lg', 
                    'border', 'border-gray-300', 'hover:border-blue-500', 'cursor-pointer',
                    'transition-colors', 'duration-200');

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = `${issue}-${question.text}`;
                radio.value = option;
                radio.classList.add('hidden');
                radio.addEventListener('change', () => {
                    // Remove selected class from all options
                    optionsContainer.querySelectorAll('.selected').forEach(el => {
                        el.classList.remove('selected', 'bg-blue-100', 'border-blue-500');
                    });
                    // Add selected class to current option
                    optionDiv.classList.add('selected', 'bg-blue-100', 'border-blue-500');
                    updateSeverityData(issue);
                });

                const label = document.createElement('label');
                label.classList.add('cursor-pointer', 'text-gray-700');
                label.textContent = option;

                optionDiv.appendChild(radio);
                optionDiv.appendChild(label);
                optionsContainer.appendChild(optionDiv);
            });

            questionDiv.appendChild(optionsContainer);
            questionContainer.appendChild(questionDiv);
        });

        severityQuestions.appendChild(questionContainer);
    });
}

function getIssueSpecificQuestions(issue) {
    // Get the questions from the PHP variable
    const severityQuestions = window.severityQuestions || {
        'default': {
            questions: [
                {
                    text: 'Did the symptoms start suddenly or gradually?',
                    options: ['Suddenly', 'Gradually', 'Not sure', 'Over time']
                },
                {
                    text: 'Are the symptoms getting worse?',
                    options: ['Getting worse', 'Staying the same', 'Getting better', 'Not sure']
                },
                {
                    text: 'What makes the symptoms better or worse?',
                    options: ['Rest helps', 'Movement makes it worse', 'No change', 'Not sure']
                },
                {
                    text: 'Are you experiencing any other symptoms?',
                    options: ['Yes, multiple symptoms', 'No other symptoms', 'Not sure', 'Mild additional symptoms']
                }
            ]
        }
    };
    return severityQuestions[issue]?.questions || severityQuestions['default'].questions;
}

function updateSeverityData(issue) {
    if (!severityData[issue]) {
        severityData[issue] = {};
    }

    // Get all radio inputs for this issue
    const inputs = document.querySelectorAll(`input[name^="${issue}-"]`);
    inputs.forEach(input => {
        if (input.checked) {
            const questionText = input.name.split('-').slice(1).join('-');
            severityData[issue][questionText] = input.value;
        }
    });

    // Enable/disable next button based on completion
    validateSeverityStep();
}

function validateSeverityStep() {
    const nextButton = document.getElementById('next-btn-3');
    console.log('Validating severity step...'); // Debug log
    console.log('Selected severity:', selectedSeverity); // Debug log
    console.log('Selected intensity:', selectedIntensity); // Debug log
    
    // Check if both severity and intensity are selected
    const isValid = selectedSeverity !== null && selectedIntensity !== null;
    
    // Enable/disable next button
    nextButton.disabled = !isValid;
    
    // Add visual feedback
    if (isValid) {
        nextButton.classList.add('active');
    } else {
        nextButton.classList.remove('active');
    }
}

// Event listeners for severity rating
document.addEventListener('DOMContentLoaded', function() {
    // Event listeners for severity rating points
    const ratingPoints = document.querySelectorAll('.rating-point');
    ratingPoints.forEach(point => {
        point.addEventListener('click', function() {
            const value = this.getAttribute('data-value');
            // Remove selected class from all points
            ratingPoints.forEach(p => p.classList.remove('selected'));
            // Add selected class to clicked point
            this.classList.add('selected');
            selectedSeverity = value;
            console.log('Selected severity:', selectedSeverity); // Debug log
            validateSeverityStep();
        });
    });

    // Event listeners for intensity options
    const intensityButtons = document.querySelectorAll('.intensity-option');
    intensityButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remove selected class from all buttons
            intensityButtons.forEach(btn => btn.classList.remove('selected'));
            // Add selected class to clicked button
            this.classList.add('selected');
            selectedIntensity = this.getAttribute('data-value');
            console.log('Selected intensity:', selectedIntensity); // Debug log
            validateSeverityStep();
        });
    });
});

// Update selected issues when moving to severity step
function updateSelectedIssues() {
    const issueCheckboxes = document.querySelectorAll('input[name="selected_issues[]"]:checked');
    selectedIssues = Array.from(issueCheckboxes).map(checkbox => checkbox.value);
    updateSeverityQuestions();
} 