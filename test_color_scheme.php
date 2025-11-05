<!DOCTYPE html>
<html lang="en" data-theme="light" id="themeRoot">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Color Scheme Test - Neural Nexus</title>
    
    <!-- MDBootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/themes.css" rel="stylesheet">
    
    <style>
        .color-test-section {
            padding: 2rem;
            margin: 1rem 0;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--bg-primary);
        }
        
        .color-swatch {
            width: 100px;
            height: 60px;
            border-radius: 8px;
            display: inline-block;
            margin: 0.5rem;
            border: 1px solid var(--border-color);
            position: relative;
        }
        
        .color-label {
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .gradient-test {
            height: 80px;
            border-radius: 8px;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Neural Nexus Color Scheme Test</h1>
            <button class="btn btn-primary" onclick="toggleTheme()">
                <i class="fas fa-moon" id="themeIcon"></i>
                <span id="themeText">Switch to Dark</span>
            </button>
        </div>
        
        <!-- Brand Colors -->
        <div class="color-test-section">
            <h3>Brand Colors</h3>
            <div class="row">
                <div class="col-md-6">
                    <div class="color-swatch" style="background: var(--neural-blue);">
                        <div class="color-label">Neural Blue</div>
                    </div>
                    <div class="color-swatch" style="background: var(--neural-cyan);">
                        <div class="color-label">Neural Cyan</div>
                    </div>
                    <div class="color-swatch" style="background: var(--neural-purple);">
                        <div class="color-label">Neural Purple</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="color-swatch" style="background: var(--neural-pink);">
                        <div class="color-label">Neural Pink</div>
                    </div>
                    <div class="color-swatch" style="background: var(--neural-green);">
                        <div class="color-label">Neural Green</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Gradients -->
        <div class="color-test-section">
            <h3>Gradients</h3>
            <div class="gradient-test" style="background: var(--gradient-primary);">
                Primary Gradient
            </div>
            <div class="gradient-test" style="background: var(--gradient-secondary);">
                Secondary Gradient
            </div>
            <div class="gradient-test" style="background: var(--gradient-accent);">
                Accent Gradient
            </div>
        </div>
        
        <!-- Theme Colors -->
        <div class="color-test-section">
            <h3>Theme Colors</h3>
            <div class="row">
                <div class="col-md-4">
                    <div class="color-swatch" style="background: var(--bg-primary); border: 2px solid var(--border-color);">
                        <div class="color-label">Background Primary</div>
                    </div>
                    <div class="color-swatch" style="background: var(--bg-secondary);">
                        <div class="color-label">Background Secondary</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="color-swatch" style="background: var(--text-primary); color: var(--bg-primary);">
                        <div class="color-label" style="color: var(--text-primary);">Text Primary</div>
                    </div>
                    <div class="color-swatch" style="background: var(--text-secondary);">
                        <div class="color-label">Text Secondary</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="color-swatch" style="background: var(--border-color);">
                        <div class="color-label">Border Color</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Component Tests -->
        <div class="color-test-section">
            <h3>Component Tests</h3>
            
            <!-- Buttons -->
            <div class="mb-3">
                <h5>Buttons</h5>
                <button class="btn btn-primary me-2">Primary</button>
                <button class="btn btn-secondary me-2">Secondary</button>
                <button class="btn btn-success me-2">Success</button>
                <button class="btn btn-danger me-2">Danger</button>
                <button class="btn btn-warning me-2">Warning</button>
                <button class="btn btn-info">Info</button>
            </div>
            
            <!-- Forms -->
            <div class="mb-3">
                <h5>Forms</h5>
                <div class="row">
                    <div class="col-md-6">
                        <input type="text" class="form-control mb-2" placeholder="Text input">
                        <select class="form-select mb-2">
                            <option>Select option</option>
                            <option>Option 1</option>
                            <option>Option 2</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <textarea class="form-control" rows="3" placeholder="Textarea"></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Cards -->
            <div class="mb-3">
                <h5>Cards</h5>
                <div class="card" style="max-width: 300px;">
                    <div class="card-body">
                        <h6 class="card-title">Card Title</h6>
                        <p class="card-text">This is a test card to verify theme colors are working correctly.</p>
                        <button class="btn btn-primary">Action</button>
                    </div>
                </div>
            </div>
            
            <!-- Code Blocks -->
            <div class="mb-3">
                <h5>Code Blocks</h5>
                <p>Inline code: <code>console.log('Hello World');</code></p>
                <pre><code>function test() {
    return "Theme colors working!";
}</code></pre>
            </div>
            
            <!-- Blockquote -->
            <div class="mb-3">
                <h5>Blockquote</h5>
                <blockquote style="border-left: 4px solid var(--neural-blue); padding-left: 1rem; background: var(--bg-secondary); padding: 1rem; border-radius: 0 8px 8px 0; color: var(--text-secondary); font-style: italic;">
                    This is a test blockquote to verify theme colors are applied correctly.
                </blockquote>
            </div>
        </div>
        
        <!-- Status -->
        <div class="color-test-section">
            <h3>✅ Color Scheme Status</h3>
            <div class="alert alert-success">
                <h5>All Color Corrections Applied:</h5>
                <ul class="mb-0">
                    <li>✅ Unified primary colors (#007bff)</li>
                    <li>✅ Enhanced dark theme support</li>
                    <li>✅ CSS variables for theme consistency</li>
                    <li>✅ Fixed hardcoded colors in articles and admin</li>
                    <li>✅ Improved gradients and brand colors</li>
                    <li>✅ Better contrast and accessibility</li>
                </ul>
            </div>
        </div>
    </div>
    
    <script>
        function toggleTheme() {
            const root = document.getElementById('themeRoot');
            const icon = document.getElementById('themeIcon');
            const text = document.getElementById('themeText');
            
            if (root.getAttribute('data-theme') === 'light') {
                root.setAttribute('data-theme', 'dark');
                icon.className = 'fas fa-sun';
                text.textContent = 'Switch to Light';
            } else {
                root.setAttribute('data-theme', 'light');
                icon.className = 'fas fa-moon';
                text.textContent = 'Switch to Dark';
            }
        }
    </script>
</body>
</html>
