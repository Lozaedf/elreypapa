<?php
/**
 * Palta - Motor de Plantillas Mejorado
 * Sistema de plantillas para El Rey Papas
 */

class Palta {
    private $template;
    private $variables;
    private $layout;
    
    public function __construct($view, $layout = 'admin') {
        $this->variables = [];
        $this->layout = $layout;
        $this->loadTemplate($view);
        $this->loadGlobalVariables();
    }
    
    /**
     * Cargar la plantilla principal
     */
    private function loadTemplate($view) {
        $viewPath = "views/{$view}.tpl.php";
        
        if (!file_exists($viewPath)) {
            throw new Exception("Vista no encontrada: {$viewPath}");
        }
        
        $this->template = file_get_contents($viewPath);
    }
    
    /**
     * Cargar variables globales de la aplicación
     */
    private function loadGlobalVariables() {
        $this->variables = array_merge($this->variables, [
            'APP_NAME' => APP_NAME,
            'APP_DESCRIPTION' => APP_DESCRIPTION,
            'APP_VERSION' => APP_VERSION,
            'BASE_URL' => BASE_URL,
            'API_URL' => API_URL,
            'CURRENT_YEAR' => date('Y'),
            'CURRENT_DATE' => date('d/m/Y'),
            'CURRENT_DATETIME' => date('d/m/Y H:i'),
            'COLOR_PRIMARY' => COLOR_PRIMARY,
            'COLOR_SECONDARY' => COLOR_SECONDARY,
            'COLOR_SUCCESS' => COLOR_SUCCESS,
            'COLOR_WARNING' => COLOR_WARNING,
            'COLOR_DANGER' => COLOR_DANGER,
            'COLOR_INFO' => COLOR_INFO,
            'COLOR_LIGHT' => COLOR_LIGHT,
            'COLOR_DARK' => COLOR_DARK
        ]);
        
        // Variables de sesión si existe usuario logueado
        if (isset($_SESSION['usuario_id'])) {
            $this->variables['USER_ID'] = $_SESSION['usuario_id'];
            $this->variables['USER_NAME'] = $_SESSION['usuario_nombre'] ?? '';
            $this->variables['USER_EMAIL'] = $_SESSION['usuario_email'] ?? '';
            $this->variables['USER_ROL'] = $_SESSION['usuario_rol'] ?? '';
            $this->variables['USER_ROL_NAME'] = ROLES[$_SESSION['usuario_rol']] ?? '';
            $this->variables['IS_LOGGED'] = 'true';
        } else {
            $this->variables['IS_LOGGED'] = 'false';
        }
    }
    
    /**
     * Asignar variables a la plantilla
     */
    public function assign($variables) {
        if (is_array($variables)) {
            $this->variables = array_merge($this->variables, $variables);
        }
    }
    
    /**
     * Procesar componentes (@component)
     */
    private function processComponents() {
        // Buscar todas las directivas @component
        preg_match_all('/@component\((.*?)\)/', $this->template, $matches);
        
        foreach ($matches[0] as $index => $fullMatch) {
            $componentName = trim($matches[1][$index], '"\'');
            $componentPath = "views/components/{$componentName}Component.tpl.php";
            
            if (file_exists($componentPath)) {
                $componentContent = file_get_contents($componentPath);
                $this->template = str_replace($fullMatch, $componentContent, $this->template);
            } else {
                logMessage("Componente no encontrado: {$componentPath}", 'WARNING');
                $this->template = str_replace($fullMatch, "<!-- Componente {$componentName} no encontrado -->", $this->template);
            }
        }
    }
    
    /**
     * Procesar layouts (@layout)
     */
    private function processLayout() {
        if ($this->layout && $this->layout !== 'none') {
            $layoutPath = "views/layouts/{$this->layout}Layout.tpl.php";
            
            if (file_exists($layoutPath)) {
                $layoutContent = file_get_contents($layoutPath);
                $this->template = str_replace('@content', $this->template, $layoutContent);
            } else {
                logMessage("Layout no encontrado: {$layoutPath}", 'WARNING');
            }
        }
    }
    
    /**
     * Procesar includes (@include)
     */
    private function processIncludes() {
        preg_match_all('/@include\((.*?)\)/', $this->template, $matches);
        
        foreach ($matches[0] as $index => $fullMatch) {
            $includeName = trim($matches[1][$index], '"\'');
            $includePath = "views/includes/{$includeName}.tpl.php";
            
            if (file_exists($includePath)) {
                $includeContent = file_get_contents($includePath);
                $this->template = str_replace($fullMatch, $includeContent, $this->template);
            } else {
                logMessage("Include no encontrado: {$includePath}", 'WARNING');
                $this->template = str_replace($fullMatch, "<!-- Include {$includeName} no encontrado -->", $this->template);
            }
        }
    }
    
    /**
     * Procesar variables {{ VARIABLE }}
     */
    private function processVariables() {
        foreach ($this->variables as $key => $value) {
            // Convertir array a JSON para variables complejas
            if (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            
            $this->template = str_replace("{{ {$key} }}", $value, $this->template);
        }
        
        // Limpiar variables no asignadas
        $this->template = preg_replace('/\{\{\s*[A-Z_]+\s*\}\}/', '', $this->template);
    }
    
    /**
     * Procesar condicionales (@if, @endif)
     */
    private function processConditionals() {
        // Patrón para @if(condicion) ... @endif
        $pattern = '/@if\((.*?)\)(.*?)@endif/s';
        
        while (preg_match($pattern, $this->template, $matches)) {
            $condition = trim($matches[1]);
            $content = $matches[2];
            $fullMatch = $matches[0];
            
            $showContent = false;
            
            // Evaluar condición simple
            if (isset($this->variables[$condition])) {
                $showContent = !empty($this->variables[$condition]) && $this->variables[$condition] !== 'false';
            } elseif (strpos($condition, '==') !== false) {
                list($var, $val) = explode('==', $condition, 2);
                $var = trim($var);
                $val = trim($val, '"\'');
                $showContent = isset($this->variables[$var]) && $this->variables[$var] == $val;
            }
            
            $replacement = $showContent ? $content : '';
            $this->template = str_replace($fullMatch, $replacement, $this->template);
        }
    }
    
    /**
     * Procesar loops (@foreach, @endforeach)
     */
    private function processLoops() {
        $pattern = '/@foreach\((.*?)\)(.*?)@endforeach/s';
        
        while (preg_match($pattern, $this->template, $matches)) {
            $loopVar = trim($matches[1]);
            $content = $matches[2];
            $fullMatch = $matches[0];
            
            $replacement = '';
            
            if (isset($this->variables[$loopVar]) && is_array($this->variables[$loopVar])) {
                foreach ($this->variables[$loopVar] as $index => $item) {
                    $loopContent = $content;
                    
                    // Reemplazar variables del loop
                    if (is_array($item)) {
                        foreach ($item as $key => $value) {
                            $loopContent = str_replace("{{ {$key} }}", $value, $loopContent);
                        }
                    }
                    
                    $loopContent = str_replace("{{ INDEX }}", $index, $loopContent);
                    $replacement .= $loopContent;
                }
            }
            
            $this->template = str_replace($fullMatch, $replacement, $this->template);
        }
    }
    
    /**
     * Generar navegación
     */
    public function generateNav() {
        $nav = '';
        $currentSlug = $_GET['slug'] ?? 'dashboard';
        
        foreach (NAV_ITEMS as $slug => $item) {
            $activeClass = ($slug === $currentSlug) ? 'active' : '';
            $nav .= "<a href='{$item['url']}' class='nav-link {$activeClass}'>";
            $nav .= "<i class='{$item['icon']}'></i> {$item['title']}";
            $nav .= "</a>";
        }
        
        $this->variables['NAVIGATION'] = $nav;
    }
    
    /**
     * Renderizar la plantilla
     */
    public function render() {
        // Generar navegación
        $this->generateNav();
        
        // Procesar en orden
        $this->processComponents();
        $this->processLayout();
        $this->processIncludes();
        $this->processConditionals();
        $this->processLoops();
        $this->processVariables();
        
        return $this->template;
    }
    
    /**
     * Mostrar la plantilla en pantalla
     */
    public function display() {
        echo $this->render();
    }
    
    /**
     * Método compatible con versión anterior
     */
    public function printToScreen() {
        $this->display();
    }
    
    /**
     * Método estático para crear y mostrar directamente
     */
    public static function view($view, $variables = [], $layout = 'admin') {
        $template = new self($view, $layout);
        $template->assign($variables);
        $template->display();
    }
}