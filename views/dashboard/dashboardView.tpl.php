<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">{{ SALUDO }}, {{ USER_NAME }}!</h1>
    <p class="page-subtitle">Resumen general del sistema - {{ FECHA_ACTUAL }} {{ HORA_ACTUAL }}</p>
</div>

<!-- Alertas del Sistema -->
@if(ALERTAS)
<div class="row mb-4">
    <div class="col-12">
        @foreach(ALERTAS)
        <div class="alert alert-{{ tipo }} alert-dismissible fade show" role="alert">
            <i class="{{ icono }} me-2"></i>
            <strong>{{ titulo }}:</strong> {{ mensaje }}
            @if(enlace)
            <a href="{{ enlace }}" class="alert-link ms-2">Ver detalles</a>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endforeach
    </div>
</div>
@endif

<!-- Estadísticas Principales -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stat-number">{{ TOTAL_CATEGORIAS }}</div>
                <div class="stat-label">Categorías</div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number">{{ TOTAL_CLIENTES }}</div>
                <div class="stat-label">Clientes</div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card bg-warning text-white">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="stat-number">{{ TOTAL_PROVEEDORES }}</div>
                <div class="stat-label">Proveedores</div>
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas Detalladas -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    Estado del Inventario
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="stat-icon text-primary mb-2">
                            <i class="fas fa-check-circle" style="font-size: 2rem;"></i>
                        </div>
                        <h4 class="text-primary">{{ PRODUCTOS_ACTIVOS }}</h4>
                        <p class="text-muted">Productos Activos</p>
                    </div>
                    
                    <div class="col-md-3 text-center">
                        <div class="stat-icon text-warning mb-2">
                            <i class="fas fa-exclamation-triangle" style="font-size: 2rem;"></i>
                        </div>
                        <h4 class="text-warning">{{ PRODUCTOS_BAJO_STOCK }}</h4>
                        <p class="text-muted">Bajo Stock</p>
                    </div>
                    
                    <div class="col-md-3 text-center">
                        <div class="stat-icon text-danger mb-2">
                            <i class="fas fa-times-circle" style="font-size: 2rem;"></i>
                        </div>
                        <h4 class="text-danger">{{ PRODUCTOS_SIN_STOCK }}</h4>
                        <p class="text-muted">Sin Stock</p>
                    </div>
                    
                    <div class="col-md-3 text-center">
                        <div class="stat-icon text-info mb-2">
                            <i class="fas fa-percentage" style="font-size: 2rem;"></i>
                        </div>
                        <h4 class="text-info">
                            @if(TOTAL_PRODUCTOS > 0)
                            {{ (PRODUCTOS_ACTIVOS * 100 / TOTAL_PRODUCTOS)|number_format:1 }}%
                            @else
                            0%
                            @endif
                        </h4>
                        <p class="text-muted">Disponibilidad</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user-shield me-2"></i>
                    Sistema
                </h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Usuarios Activos</span>
                    <span class="badge bg-success">{{ USUARIOS_ACTIVOS }}</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Total Usuarios</span>
                    <span class="badge bg-primary">{{ TOTAL_USUARIOS }}</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Versión Sistema</span>
                    <span class="badge bg-info">{{ APP_VERSION }}</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                    <span>Tu Rol</span>
                    <span class="badge bg-secondary">{{ USER_ROL_NAME }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Productos con Bajo Stock -->
@if(PRODUCTOS_BAJO_STOCK)
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Productos con Bajo Stock
                </h5>
                <a href="?slug=productos&filter=bajo_stock" class="btn btn-sm btn-outline-primary">
                    Ver Todos
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Stock Actual</th>
                                <th>Stock Mínimo</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(PRODUCTOS_BAJO_STOCK)
                            <tr>
                                <td><code>{{ codigo }}</code></td>
                                <td>{{ nombre }}</td>
                                <td>
                                    <span class="badge bg-{{ stock == 0 ? 'danger' : 'warning' }}">
                                        {{ stock }}
                                    </span>
                                </td>
                                <td>{{ stock_minimo }}</td>
                                <td>
                                    @if(stock == 0)
                                    <span class="badge bg-danger">Sin Stock</span>
                                    @else
                                    <span class="badge bg-warning">Bajo Stock</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="?slug=productos-form&id={{ id }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?slug=compras-form&producto={{ id }}" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-plus"></i> Comprar
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Accesos Rápidos -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-rocket me-2"></i>
                    Accesos Rápidos
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <a href="?slug=productos-form" class="btn btn-outline-primary w-100 py-3">
                            <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
                            Nuevo Producto
                        </a>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-3">
                        <a href="?slug=ventas-form" class="btn btn-outline-success w-100 py-3">
                            <i class="fas fa-cash-register fa-2x mb-2"></i><br>
                            Nueva Venta
                        </a>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-3">
                        <a href="?slug=compras-form" class="btn btn-outline-info w-100 py-3">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i><br>
                            Nueva Compra
                        </a>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-3">
                        <a href="?slug=clientes-form" class="btn btn-outline-secondary w-100 py-3">
                            <i class="fas fa-user-plus fa-2x mb-2"></i><br>
                            Nuevo Cliente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto refresh stats every 5 minutes
    setInterval(function() {
        // Solo refrescar si la página está visible
        if (!document.hidden) {
            refreshStats();
        }
    }, 300000); // 5 minutos
    
    function refreshStats() {
        // Implementar llamada AJAX para refrescar estadísticas
        // Por ahora solo recargar la página
        if (confirm('¿Desea actualizar las estadísticas?')) {
            window.location.reload();
        }
    }
    
    // Animación de contadores
    animateCounters();
    
    function animateCounters() {
        const counters = document.querySelectorAll('.stat-number');
        
        counters.forEach(counter => {
            const target = parseInt(counter.textContent);
            const increment = target / 50; // Dividir en 50 pasos
            let current = 0;
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    counter.textContent = target;
                    clearInterval(timer);
                } else {
                    counter.textContent = Math.floor(current);
                }
            }, 20); // 20ms entre cada incremento
        });
    }
});
</script>-card bg-primary text-white">
            <div class="card-body">
                <div class="stat-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-number">{{ TOTAL_PRODUCTOS }}</div>
                <div class="stat-label">Total Productos</div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat