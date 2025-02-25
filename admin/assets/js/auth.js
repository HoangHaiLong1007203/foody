const API_URL = 'http://localhost/backend/api';

async function handleLogin(event) {
    event.preventDefault();
    
    const form = event.target;
    const username = form.username.value;
    const password = form.password.value;
    
    try {
        const response = await fetch(`${API_URL}/auth/login.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username, password })
        });
        
        const data = await response.json();
        
        if (response.ok) {
            // Lưu token và thông tin user
            localStorage.setItem('token', data.token);
            localStorage.setItem('user', JSON.stringify(data.user));
            
            // Chuyển hướng đến dashboard
            window.location.href = 'dashboard.html';
        } else {
            showAlert(data.error);
        }
    } catch (error) {
        showAlert('Có lỗi xảy ra, vui lòng thử lại sau.');
    }
}

function showAlert(message) {
    const alertBox = document.getElementById('alertMessage');
    const alertText = document.getElementById('alertText');
    alertText.textContent = message;
    alertBox.style.display = 'block';
    
    setTimeout(() => {
        alertBox.style.display = 'none';
    }, 5000);
}

// Kiểm tra token khi load trang
document.addEventListener('DOMContentLoaded', () => {
    const token = localStorage.getItem('token');
    if (token) {
        window.location.href = 'dashboard.html';
    }
}); 