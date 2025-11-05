<?php
/**
 * Neural Nexus - Content Setup Script
 * This script imports sample AI and Robotics content
 */

require_once 'config/config.php';

echo "<h2>Neural Nexus Content Setup</h2>";

try {
    $db = getDB();
    
    echo "<p>Setting up sample AI and Robotics content...</p>";
    
    // Read and execute the sample content SQL
    $sql_content = file_get_contents('database/sample_content.sql');
    
    if ($sql_content) {
        // Split by semicolons and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql_content)));
        
        $success_count = 0;
        foreach ($statements as $statement) {
            if (!empty($statement) && !str_starts_with(trim($statement), '--')) {
                try {
                    $db->exec($statement);
                    $success_count++;
                } catch (Exception $e) {
                    echo "<p style='color: orange;'>Warning: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            }
        }
        
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
        echo "<h3>✅ Content Setup Complete!</h3>";
        echo "<p><strong>Successfully executed {$success_count} SQL statements</strong></p>";
        echo "</div>";
        
        // Create sample project files
        createSampleProjectFiles();
        
        // Display summary
        displayContentSummary($db);
        
    } else {
        throw new Exception("Could not read sample_content.sql file");
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

function createSampleProjectFiles() {
    echo "<h3>Creating Sample Project Files...</h3>";
    
    // Create uploads directories if they don't exist
    $dirs = [
        'uploads/projects',
        'uploads/projects/files',
        'uploads/courses',
        'uploads/articles'
    ];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            echo "<p>Created directory: {$dir}</p>";
        }
    }
    
    // Create sample README files for projects
    $project_files = [
        [
            'project_id' => 1,
            'filename' => 'yolo_detection_readme.txt',
            'original_name' => 'YOLO Object Detection - README.txt',
            'content' => "YOLO Object Detection Project\n\nThis project implements real-time object detection using YOLO algorithm.\n\nRequirements:\n- Python 3.8+\n- OpenCV 4.x\n- NumPy\n- Pre-trained YOLO weights\n\nInstallation:\n1. pip install opencv-python numpy\n2. Download YOLO weights from official repository\n3. Run python detect.py --input video.mp4\n\nFeatures:\n- Real-time detection\n- Multiple object classes\n- Confidence scoring\n- Bounding box visualization\n\nFor more details, visit: https://github.com/neuralnexus/yolo-detection"
        ],
        [
            'project_id' => 2,
            'filename' => 'neural_network_code.py',
            'original_name' => 'Neural Network Implementation.py',
            'content' => "# Neural Network from Scratch\n# Implementation using only NumPy\n\nimport numpy as np\nimport matplotlib.pyplot as plt\n\nclass NeuralNetwork:\n    def __init__(self, layers):\n        self.layers = layers\n        self.weights = []\n        self.biases = []\n        \n        # Initialize weights and biases\n        for i in range(len(layers)-1):\n            w = np.random.randn(layers[i], layers[i+1]) * 0.1\n            b = np.zeros((1, layers[i+1]))\n            self.weights.append(w)\n            self.biases.append(b)\n    \n    def sigmoid(self, x):\n        return 1 / (1 + np.exp(-np.clip(x, -500, 500)))\n    \n    def sigmoid_derivative(self, x):\n        return x * (1 - x)\n    \n    def forward(self, X):\n        self.activations = [X]\n        \n        for i in range(len(self.weights)):\n            z = np.dot(self.activations[i], self.weights[i]) + self.biases[i]\n            a = self.sigmoid(z)\n            self.activations.append(a)\n        \n        return self.activations[-1]\n    \n    def backward(self, X, y, learning_rate):\n        m = X.shape[0]\n        \n        # Calculate output layer error\n        output_error = self.activations[-1] - y\n        \n        # Backpropagate the error\n        for i in range(len(self.weights)-1, -1, -1):\n            # Calculate gradients\n            dW = np.dot(self.activations[i].T, output_error) / m\n            db = np.sum(output_error, axis=0, keepdims=True) / m\n            \n            # Update weights and biases\n            self.weights[i] -= learning_rate * dW\n            self.biases[i] -= learning_rate * db\n            \n            # Calculate error for previous layer\n            if i > 0:\n                output_error = np.dot(output_error, self.weights[i].T) * self.sigmoid_derivative(self.activations[i])\n    \n    def train(self, X, y, epochs, learning_rate):\n        losses = []\n        \n        for epoch in range(epochs):\n            # Forward pass\n            predictions = self.forward(X)\n            \n            # Calculate loss\n            loss = np.mean((predictions - y) ** 2)\n            losses.append(loss)\n            \n            # Backward pass\n            self.backward(X, y, learning_rate)\n            \n            if epoch % 100 == 0:\n                print(f'Epoch {epoch}, Loss: {loss:.4f}')\n        \n        return losses\n\n# Example usage:\n# nn = NeuralNetwork([2, 4, 1])\n# X = np.array([[0,0], [0,1], [1,0], [1,1]])\n# y = np.array([[0], [1], [1], [0]])  # XOR problem\n# losses = nn.train(X, y, 1000, 0.1)\n"
        ],
        [
            'project_id' => 3,
            'filename' => 'robot_navigation_launch.xml',
            'original_name' => 'Robot Navigation Launch File.xml',
            'content' => "<?xml version=\"1.0\"?>\n<launch>\n  <!-- Robot Navigation Launch File -->\n  \n  <!-- Load robot description -->\n  <param name=\"robot_description\" command=\"$(find xacro)/xacro --inorder $(find robot_description)/urdf/robot.urdf.xacro\" />\n  \n  <!-- Start robot state publisher -->\n  <node name=\"robot_state_publisher\" pkg=\"robot_state_publisher\" type=\"robot_state_publisher\" />\n  \n  <!-- Start joint state publisher -->\n  <node name=\"joint_state_publisher\" pkg=\"joint_state_publisher\" type=\"joint_state_publisher\" />\n  \n  <!-- Launch LIDAR -->\n  <node name=\"lidar_node\" pkg=\"urg_node\" type=\"urg_node\">\n    <param name=\"ip_address\" value=\"192.168.1.10\"/>\n    <param name=\"frame_id\" value=\"laser\"/>\n  </node>\n  \n  <!-- Start mapping -->\n  <node name=\"slam_gmapping\" pkg=\"gmapping\" type=\"slam_gmapping\">\n    <param name=\"map_update_interval\" value=\"1.0\"/>\n    <param name=\"maxUrange\" value=\"16.0\"/>\n    <param name=\"sigma\" value=\"0.05\"/>\n    <param name=\"kernelSize\" value=\"1\"/>\n    <param name=\"lstep\" value=\"0.05\"/>\n    <param name=\"astep\" value=\"0.05\"/>\n  </node>\n  \n  <!-- Navigation stack -->\n  <node name=\"move_base\" pkg=\"move_base\" type=\"move_base\">\n    <rosparam file=\"$(find robot_navigation)/config/costmap_common_params.yaml\" command=\"load\" ns=\"global_costmap\" />\n    <rosparam file=\"$(find robot_navigation)/config/costmap_common_params.yaml\" command=\"load\" ns=\"local_costmap\" />\n    <rosparam file=\"$(find robot_navigation)/config/local_costmap_params.yaml\" command=\"load\" />\n    <rosparam file=\"$(find robot_navigation)/config/global_costmap_params.yaml\" command=\"load\" />\n    <rosparam file=\"$(find robot_navigation)/config/base_local_planner_params.yaml\" command=\"load\" />\n  </node>\n  \n  <!-- RViz visualization -->\n  <node name=\"rviz\" pkg=\"rviz\" type=\"rviz\" args=\"-d $(find robot_navigation)/rviz/navigation.rviz\"/>\n  \n</launch>"
        ]
    ];
    
    try {
        $db = getDB();
        
        foreach ($project_files as $file_data) {
            // Create physical file
            $file_path = "uploads/projects/files/" . $file_data['filename'];
            file_put_contents($file_path, $file_data['content']);
            
            // Insert into database
            $stmt = $db->prepare("
                INSERT INTO project_files (project_id, filename, original_name, file_path, file_size, file_type, description, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $file_size = strlen($file_data['content']);
            $file_type = pathinfo($file_data['original_name'], PATHINFO_EXTENSION);
            $description = "Sample project file for " . $file_data['original_name'];
            
            $stmt->execute([
                $file_data['project_id'],
                $file_data['filename'],
                $file_data['original_name'],
                $file_path,
                $file_size,
                $file_type,
                $description
            ]);
            
            echo "<p>✅ Created: {$file_data['original_name']}</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error creating project files: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

function displayContentSummary($db) {
    echo "<h3>Content Summary</h3>";
    
    try {
        // Count projects by category
        $projects = $db->query("
            SELECT c.name, COUNT(p.id) as count 
            FROM categories c 
            LEFT JOIN projects p ON c.id = p.category_id AND p.status = 'published'
            GROUP BY c.id, c.name
            ORDER BY count DESC
        ")->fetchAll();
        
        // Count courses
        $course_count = $db->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn();
        
        // Count articles
        $article_count = $db->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
        
        // Count project files
        $file_count = $db->query("SELECT COUNT(*) FROM project_files")->fetchColumn();
        
        echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; padding: 15px; border-radius: 5px;'>";
        echo "<h4>📊 Content Statistics</h4>";
        echo "<ul>";
        echo "<li><strong>Courses:</strong> {$course_count}</li>";
        echo "<li><strong>Articles:</strong> {$article_count}</li>";
        echo "<li><strong>Project Files:</strong> {$file_count}</li>";
        echo "<li><strong>Projects by Category:</strong></li>";
        echo "<ul>";
        foreach ($projects as $project) {
            if ($project['count'] > 0) {
                echo "<li>{$project['name']}: {$project['count']} projects</li>";
            }
        }
        echo "</ul>";
        echo "</ul>";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Error generating summary: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li><a href='?' target='_blank'>Visit your Neural Nexus homepage</a> to see the new content</li>";
echo "<li><a href='?page=projects' target='_blank'>Browse the AI & Robotics projects</a></li>";
echo "<li><a href='?page=courses' target='_blank'>Check out the learning courses</a></li>";
echo "<li><a href='admin/' target='_blank'>Manage content in the admin panel</a></li>";
echo "<li><strong>Delete this file after use for security!</strong></li>";
echo "</ol>";

echo "<hr>";
echo "<p><em>This setup script has populated your Neural Nexus platform with high-quality AI and Robotics educational content!</em></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
h2, h3, h4 { color: #333; }
ul, ol { margin-left: 20px; }
</style>
