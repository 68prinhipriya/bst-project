<?php
// --- 1. ส่วนเชื่อมต่อฐานข้อมูล ---
$host     = getenv('DB_HOST') ?: "bstdb-pmariadb-uidagm"; 
$username = getenv('DB_USER') ?: "priya";
$password = getenv('DB_PASS') ?: "Priya_2004";
$dbname   = getenv('DB_NAME') ?: "tree_db";

$conn = new mysqli($host, $username, $password);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    $db_status = "❌ Connection Failed: " . $conn->connect_error;
} else {
    // 2. สร้าง DB และ Table อัตโนมัติ (คะแนนข้อ 3)
    $conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
    $conn->select_db($dbname);
    
    $sql_create_table = "CREATE TABLE IF NOT EXISTS bst_nodes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        node_value INT NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql_create_table);
    $db_status = "✅ Connected to MariaDB ($host)";
}

// 3. ส่วนของการจัดการข้อมูล (Add/Delete) - แก้ไขบั๊กเลข 0 โดยการเช็คค่าว่าง
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_val']) && $_POST['add_val'] !== "") {
        $val = (int)$_POST['add_val'];
        $conn->query("INSERT INTO bst_nodes (node_value) VALUES ($val)");
    } elseif (isset($_POST['del_val']) && $_POST['del_val'] !== "") {
        $val = (int)$_POST['del_val'];
        $conn->query("DELETE FROM bst_nodes WHERE node_value = $val");
    }
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit();
}

// 4. ดึงข้อมูลจากฐานข้อมูลมาวาดต้นไม้
$db_nodes = [];
$res = $conn->query("SELECT node_value FROM bst_nodes ORDER BY id ASC");
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $db_nodes[] = (int)$row['node_value'];
    }
} else {
    // ถ้า DB ว่าง ให้แสดงตัวอย่างตั้งต้น
    $db_nodes = [50, 30, 70, 20, 40, 60, 80]; 
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบจัดการ BST แบบเรียบง่าย</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4a90e2;   /* สีฟ้า */
            --success: #2ecc71;   /* สีเขียว */
            --warning: #f39c12;   /* สีส้ม */
            --danger: #e74c3c;    /* สีแดง */
            --bg: #f8f9fa;
            --text: #2c3e50;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            text-align: center;
            margin: 0; padding: 20px;
        }

        h1 {
            color: var(--text);
            margin-bottom: 20px;
        }

        /* กล่องควบคุม */
        .control-panel {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            display: inline-block;
            max-width: 600px;
            width: 100%;
        }

        input {
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            font-family: 'Sarabun';
            width: 60%;
            text-align: center;
            outline: none;
            transition: 0.3s;
        }
        input:focus { border-color: var(--primary); }

        /* ปุ่มกด */
        .btn-group { margin-top: 15px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        
        button {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            font-family: 'Sarabun';
            cursor: pointer;
            color: white;
            transition: transform 0.2s;
        }
        button:hover { transform: translateY(-2px); opacity: 0.9; }

        .btn-add { background-color: var(--success); }
        .btn-find { background-color: var(--primary); }
        .btn-edit { background-color: var(--warning); }
        .btn-del { background-color: var(--danger); }

        #status-msg {
            margin-top: 15px;
            font-weight: 500;
            min-height: 24px;
            color: #666;
        }

        /* พื้นที่แสดงต้นไม้ */
        #tree-area {
            position: relative;
            margin-top: 30px;
            height: 600px;
            background: white;
            border-radius: 12px;
            border: 1px solid #eee;
            overflow: auto; /* เลื่อนดูได้ถ้าต้นไม้ใหญ่ */
            box-shadow: inset 0 0 20px rgba(0,0,0,0.02);
        }

        /* ตัวโหนด (วงกลม) */
        .node {
            width: 50px; height: 50px;
            background: white;
            border: 2px solid var(--text);
            border-radius: 50%;
            display: flex; justify-content: center; align-items: center;
            position: absolute;
            font-weight: bold;
            font-size: 18px;
            z-index: 2;
            transition: all 0.5s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        /* สีไฮไลท์เวลาค้นหาเจอ */
        .highlight {
            background-color: var(--primary) !important;
            color: white !important;
            border-color: var(--primary) !important;
            transform: scale(1.2);
            box-shadow: 0 0 15px rgba(74, 144, 226, 0.5);
        }

        .updated {
            background-color: var(--warning) !important;
            color: white !important;
            border-color: var(--warning) !important;
            transform: scale(1.2);
        }

        /* เส้นเชื่อม */
        .line {
            position: absolute;
            background-color: #ccc;
            height: 2px;
            transform-origin: 0 0;
            z-index: 1;
        }

        /* เครดิตเล็กๆ ด้านล่าง */
        .footer {
            margin-top: 20px;
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>

    <h1>🌳 โปรแกรมโครงสร้างข้อมูลต้นไม้ (BST)</h1>

    <div class="control-panel">
        <input type="number" id="inputVal" placeholder="ใส่ตัวเลขที่นี่..." onkeydown="if(event.key==='Enter') doAction('add')">
        
        <div class="btn-group">
            <button class="btn-add" onclick="doAction('add')">➕ เพิ่มข้อมูล</button>
            <button class="btn-find" onclick="doAction('find')">🔍 ค้นหา</button>
            <button class="btn-edit" onclick="doAction('edit')">✏️ แก้ไข</button>
            <button class="btn-del" onclick="doAction('del')">🗑️ ลบข้อมูล</button>
        </div>
        
        <div id="status-msg">สถานะ: ระบบพร้อมใช้งาน</div>
    </div>

    <div id="tree-area">
        </div>

    <div class="footer">
        พัฒนาด้วย HTML + JavaScript (เรียบง่าย & ใช้งานได้จริง)
    </div>

    <script>
        // --- ส่วนที่ 1: ระบบจัดการข้อมูล (Logic) ---
        class Node {
            constructor(data) {
                this.data = data;
                this.left = null; this.right = null;
                this.x = 0; this.y = 0;
            }
        }

        class BST {
            constructor() { this.root = null; }

            // เพิ่มข้อมูล
            insert(data) {
                if(!this.root) this.root = new Node(data);
                else this._insert(this.root, new Node(data));
            }
            _insert(node, newNode) {
                if(newNode.data < node.data) {
                    if(!node.left) node.left = newNode; else this._insert(node.left, newNode);
                } else {
                    if(!node.right) node.right = newNode; else this._insert(node.right, newNode);
                }
            }

            // ค้นหา
            search(node, data) {
                if(!node) return null;
                if(data < node.data) return this.search(node.left, data);
                else if(data > node.data) return this.search(node.right, data);
                else return node;
            }

            // ลบข้อมูล
            remove(data) { this.root = this._remove(this.root, data); }
            _remove(node, key) {
                if(!node) return null;
                if(key < node.data) {
                    node.left = this._remove(node.left, key); return node;
                } else if(key > node.data) {
                    node.right = this._remove(node.right, key); return node;
                } else {
                    if(!node.left && !node.right) return null;
                    if(!node.left) return node.right;
                    if(!node.right) return node.left;
                    let aux = this._findMin(node.right);
                    node.data = aux.data;
                    node.right = this._remove(node.right, aux.data);
                    return node;
                }
            }
            _findMin(node) { while(node.left) node = node.left; return node; }
        }

        // --- ส่วนที่ 2: การทำงานหน้าเว็บ (Controller) ---
        const bst = new BST();
        const container = document.getElementById('tree-area');
        const msgBox = document.getElementById('status-msg');
        let nodeElements = {}; // เก็บ Element เอาไว้ทำไฮไลท์

        function showStatus(text, color = '#666') {
            msgBox.innerText = text;
            msgBox.style.color = color;
        }

        function doAction(action) {
            const input = document.getElementById('inputVal');
            const val = parseInt(input.value);

            // เช็คว่าใส่ตัวเลขไหม (ยกเว้นกดปุ่มแล้วไม่ใส่ค่า)
            if (isNaN(val)) {
                showStatus("กรุณาใส่ตัวเลขก่อนนะครับ", "red");
                return;
            }

            if (action === 'add') {
                if (bst.search(bst.root, val)) {
                    showStatus(`เลข ${val} มีอยู่ในระบบแล้วครับ`, "orange");
                } else {
                    bst.insert(val);
                    drawTree();
                    showStatus(`เพิ่มเลข ${val} เรียบร้อย`, "green");
                }

            } else if (action === 'find') {
                const found = bst.search(bst.root, val);
                if (found) {
                    showStatus(`เจอเลข ${val} อยู่ในต้นไม้ครับ`, "blue");
                    highlightNode(val, 'highlight');
                } else {
                    showStatus(`หาเลข ${val} ไม่เจอครับ`, "red");
                }

            } else if (action === 'edit') {
                // เช็คก่อนว่ามีตัวเลขเดิมไหม
                if (!bst.search(bst.root, val)) {
                    showStatus(`หาเลข ${val} ไม่เจอ เลยแก้ไขไม่ได้ครับ`, "red");
                    return;
                }
                // ถามเลขใหม่
                let newVal = prompt(`ต้องการเปลี่ยนเลข ${val} เป็นเลขอะไรครับ?`);
                newVal = parseInt(newVal);

                if (isNaN(newVal)) return; // ถ้ากดยกเลิก
                if (bst.search(bst.root, newVal)) {
                    showStatus(`แก้ไม่ได้ เพราะเลข ${newVal} มีอยู่แล้ว`, "orange");
                    return;
                }

                // ลบตัวเก่า -> ใส่ตัวใหม่
                bst.remove(val);
                bst.insert(newVal);
                drawTree();
                showStatus(`แก้ไขจาก ${val} เป็น ${newVal} สำเร็จ`, "orange");
                highlightNode(newVal, 'updated');

            } else if (action === 'del') {
                if (!bst.search(bst.root, val)) {
                    showStatus(`หาเลข ${val} ไม่เจอ ลบไม่ได้ครับ`, "red");
                } else {
                    bst.remove(val);
                    drawTree();
                    showStatus(`ลบเลข ${val} ออกจากระบบแล้ว`, "red");
                }
            }

            // เคลียร์ช่อง input
            input.value = '';
            input.focus();
        }

        // --- ส่วนที่ 3: วาดรูป (Drawing) ---
        function drawTree() {
            container.innerHTML = ''; // ล้างหน้าจอเก่า
            nodeElements = {}; 

            if (bst.root) {
                // คำนวณตำแหน่งเริ่มต้น (กึ่งกลางจอ)
                const startX = container.offsetWidth / 2;
                calculatePos(bst.root, startX, 40, container.offsetWidth / 4);
                
                // วาดเส้นก่อน แล้วค่อยวาดวงกลม (เส้นจะได้อยู่ข้างหลัง)
                renderLines(bst.root);
                renderNodes(bst.root);
            }
        }

        // คำนวณพิกัด X, Y แบบ Recursive
        function calculatePos(node, x, y, offset) {
            node.x = x; node.y = y;
            const nextOffset = Math.max(offset / 1.8, 40); // ลดระยะห่างลงเรื่อยๆ
            
            if (node.left) calculatePos(node.left, x - offset, y + 80, nextOffset);
            if (node.right) calculatePos(node.right, x + offset, y + 80, nextOffset);
        }

        function renderNodes(node) {
            if (!node) return;
            const div = document.createElement('div');
            div.className = 'node';
            div.innerText = node.data;
            div.style.left = (node.x - 25) + 'px'; // -25 คือครึ่งหนึ่งของขนาด 50px
            div.style.top = (node.y - 25) + 'px';
            
            container.appendChild(div);
            nodeElements[node.data] = div; // เก็บไว้อ้างอิงตอนไฮไลท์

            renderNodes(node.left);
            renderNodes(node.right);
        }

        function renderLines(node) {
            if (!node) return;
            if (node.left) drawLine(node.x, node.y, node.left.x, node.left.y);
            if (node.right) drawLine(node.x, node.y, node.right.x, node.right.y);
            
            renderLines(node.left);
            renderLines(node.right);
        }

        function drawLine(x1, y1, x2, y2) {
            const length = Math.sqrt((x2 - x1) ** 2 + (y2 - y1) ** 2);
            const angle = Math.atan2(y2 - y1, x2 - x1) * 180 / Math.PI;
            
            const line = document.createElement('div');
            line.className = 'line';
            line.style.width = length + 'px';
            line.style.left = x1 + 'px';
            line.style.top = y1 + 'px';
            line.style.transform = `rotate(${angle}deg)`;
            
            container.appendChild(line);
        }

        function highlightNode(val, className) {
            const el = nodeElements[val];
            if (el) {
                // ลบไฮไลท์เก่าออกก่อน
                document.querySelectorAll('.node').forEach(n => {
                    n.classList.remove('highlight');
                    n.classList.remove('updated');
                });
                
                el.classList.add(className);
                // อีก 2 วินาทีให้ไฮไลท์หายไป
                setTimeout(() => el.classList.remove(className), 2000);
            }
        }

        // ใส่ข้อมูลตัวอย่างให้ตอนเปิดมา
        [50, 30, 70, 20, 40, 60, 80].forEach(n => bst.insert(n));
        drawTree();
    </script>
</body>
</html>
