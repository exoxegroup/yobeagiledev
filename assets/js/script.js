document.addEventListener('DOMContentLoaded', function() {
    // Sidebar toggle functionality
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    if (sidebarCollapse) {
        sidebarCollapse.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('content').classList.toggle('active');
        });
    }

    // Close sidebar on mobile when clicking outside
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        
        if (window.innerWidth <= 768 && sidebar && sidebarCollapse) {
            if (!sidebar.contains(event.target) && !sidebarCollapse.contains(event.target) && !sidebar.classList.contains('active')) {
                sidebar.classList.add('active');
                document.getElementById('content').classList.remove('active');
            }
        }
    });
});

// Show/Hide Add User Form
function showAddForm() {
    document.getElementById('editUserForm').style.display = 'none';
    document.getElementById('addUserForm').style.display = 'block';
}

function hideAddForm() {
    document.getElementById('addUserForm').style.display = 'none';
}

// Show/Hide Edit User Form
function showEditForm(userId) {
    const addForm = document.getElementById('addUserForm');
    const editForm = document.getElementById('editUserForm');
    
    if (addForm) addForm.style.display = 'none';
    if (!editForm) {
        console.error('Edit form element not found');
        alert('Error: Edit form not found');
        return;
    }
    
    // Fetch user data
    fetch(`user-actions.php?action=get_user&id=${userId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Raw response:', text);
                    throw new Error('Invalid JSON response');
                }
            });
        })
        .then(data => {
            if (data.success && data.user) {
                // Populate form fields
                const username = document.getElementById('edit_username');
                const email = document.getElementById('edit_email');
                const password = document.getElementById('edit_password');
                const userId_input = document.getElementById('edit_user_id');
                const rolesSelect = document.getElementById('edit_roles');

                if (!username || !email || !password || !userId_input || !rolesSelect) {
                    throw new Error('One or more form elements not found');
                }

                username.value = data.user.username || '';
                email.value = data.user.email || '';
                password.value = '';
                userId_input.value = userId;
                
                // Handle roles selection
                Array.from(rolesSelect.options).forEach(option => {
                    option.selected = (data.user.roles || []).includes(parseInt(option.value));
                });
                
                // Show the form
                editForm.style.display = 'block';
            } else {
                throw new Error(data.message || 'Failed to fetch user data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching user data: ' + error.message);
        });
}

function hideEditForm() {
    document.getElementById('editUserForm').style.display = 'none';
}

// Delete User
function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('user_id', userId);

        fetch('user-actions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert('Error deleting user: ' + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
}