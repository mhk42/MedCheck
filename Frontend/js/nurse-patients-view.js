// Function to update the waiting room list
function updateWaitingRoomList() {
    fetch('update_patient_status.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the waiting room list
                const waitingRoomList = document.querySelector('.space-y-4');
                waitingRoomList.innerHTML = ''; // Clear current list

                // Add updated patients
                data.patients.forEach((patient, index) => {
                    const patientDiv = document.createElement('div');
                    patientDiv.className = 'bg-gray-50 p-4 rounded-lg';
                    patientDiv.innerHTML = `
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="text-gray-500 mr-2">${index + 1}.</span>
                                <span class="font-semibold">${patient.initials}.</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="px-3 py-1 rounded-full text-sm bg-blue-100 text-blue-800 patient-wait-time"
                                      data-checkin-time="${patient.check_in_time}"
                                      data-estimated-time="${patient.estimated_wait_time}">
                                    ${formatWaitTime(patient.estimated_wait_time)}
                                </span>
                                <button onclick="checkInPatient(${patient.id}, '${patient.name}')" 
                                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                                    Check In
                                </button>
                            </div>
                        </div>
                    `;
                    waitingRoomList.appendChild(patientDiv);
                });

                // Update wait times for all patients
                updateWaitTimes();
            }
        })
        .catch(error => console.error('Error updating waiting room:', error));
}

// Function to format wait time
function formatWaitTime(minutes) {
    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;
        return `${hours}h ${remainingMinutes > 0 ? remainingMinutes + 'm' : ''}`;
    }
    return `${minutes}m`;
}

// Function to update wait times
function updateWaitTimes() {
    const waitTimeElements = document.querySelectorAll('.patient-wait-time');
    waitTimeElements.forEach(element => {
        const checkInTime = new Date(element.dataset.checkinTime);
        const estimatedTime = parseInt(element.dataset.estimatedTime);
        const currentTime = new Date();
        const elapsedMinutes = Math.floor((currentTime - checkInTime) / (1000 * 60));
        const remainingTime = Math.max(0, estimatedTime - elapsedMinutes);
        element.textContent = formatWaitTime(remainingTime);
    });
}

// Function to check in a patient
function checkInPatient(patientId, patientName) {
    fetch('handle_checkin_response.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            patient_id: patientId,
            action: 'check_in'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success notification
            showNotification(`Patient ${patientName} has been checked in successfully`);
            // Update the list
            updateWaitingRoomList();
        } else {
            showNotification('Failed to check in patient', 'error');
        }
    })
    .catch(error => {
        console.error('Error checking in patient:', error);
        showNotification('Error checking in patient', 'error');
    });
}

// Function to show notifications
function showNotification(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type === 'error' ? 'bg-red-100' : 'bg-green-100'}`;
    toast.innerHTML = `
        <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i>
        <div class="toast-content">
            <p class="toast-message">${message}</p>
            <span class="toast-timestamp">${new Date().toLocaleTimeString()}</span>
        </div>
    `;
    toastContainer.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
}

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    // Update the list immediately
    updateWaitingRoomList();
    
    // Set up periodic updates (every 30 seconds)
    setInterval(updateWaitingRoomList, 30000);
    
    // Update wait times every minute
    setInterval(updateWaitTimes, 60000);
}); 