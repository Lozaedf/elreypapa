@if(ERROR_MESSAGE)
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i>
    {{ ERROR_MESSAGE }}
</div>
@endif

@if(SUCCESS_MESSAGE)
<div class="alert alert-success">
    <i class="fas fa-check-circle me-2"></i>
    {{ SUCCESS_MESSAGE }}
</div>
@endif

<form method="POST" action="?slug=login" id="loginForm">
    <div class="form-group">
        <label for="usuario">Usuario o Email</label>
        <div class="input-group">
            <i class="fas fa-user"></i>
            <input 
                type="text" 
                id="usuario" 
                name="usuario" 
                placeholder="Ingrese su usuario o email"
                value="{{ USUARIO_VALUE }}"
                required
                autocomplete="username"
            >
        </div>
    </div>

    <div class="form-group">
        <label for="password">Contraseña</label>
        <div class="input-group">
            <i class="fas fa-lock"></i>
            <input 
                type="password" 
                id="password" 
                name="password" 
                placeholder="Ingrese su contraseña"
                required
                autocomplete="current-password"
            >
        </div>
    </div>

    <div class="form-group">
        <button type="submit" name="btn_login" class="btn-login">
            <i class="fas fa-sign-in-alt me-2"></i>
            Iniciar Sesión
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('loginForm');
    const submitButton = form.querySelector('.btn-login');
    const originalText = submitButton.innerHTML;
    
    form.addEventListener('submit', function(e) {
        // Mostrar loading
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Iniciando...';
        
        // Validar campos antes de enviar
        const usuario = document.getElementById('usuario').value.trim();
        const password = document.getElementById('password').value;
        
        if (!usuario || !password) {
            e.preventDefault();
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
            
            showAlert('Por favor complete todos los campos', 'warning');
            return false;
        }
        
        // Si todo está correcto, el formulario se enviará normalmente
        // El loading se mantendrá hasta la respuesta del servidor
    });
    
    // Función para mostrar alertas
    function showAlert(message, type = 'info') {
        // Remover alerta existente
        const existingAlert = document.querySelector('.alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i>${message}`;
        
        // Insertar antes del formulario
        form.parentNode.insertBefore(alertDiv, form);
        
        // Auto remover después de 5 segundos
        setTimeout(() => {
            if (alertDiv) {
                alertDiv.remove();
            }
        }, 5000);
    }
    
    // Efecto de focus en los inputs
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentNode.style.borderColor = '{{ COLOR_SECONDARY }}';
            this.parentNode.style.boxShadow = '0 0 0 3px rgba(52, 152, 219, 0.1)';
        });
        
        input.addEventListener('blur', function() {
            this.parentNode.style.borderColor = '#e1e5e9';
            this.parentNode.style.boxShadow = 'none';
        });
    });
    
    // Mostrar/ocultar contraseña
    const passwordInput = document.getElementById('password');
    const togglePassword = document.createElement('i');
    togglePassword.className = 'fas fa-eye';
    togglePassword.style.cssText = 'position: absolute; right: 0.8rem; top: 50%; transform: translateY(-50%); cursor: pointer; color: #999;';
    
    passwordInput.parentNode.appendChild(togglePassword);
    
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
    });
});
</script>