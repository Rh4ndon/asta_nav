if (!localStorage.getItem('is_logged_in') && !localStorage.getItem('role')) {
    window.location.href = '../../index.html?error=You are not logged in!';
}