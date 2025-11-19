<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.4.2/mammoth.browser.min.js"></script>
    <script src="https://cdn.tiny.cloud/1/0shliwfhvyu0ukcha6jtci7vefgp5vosiyqft69g7e0qel7t/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <link rel="stylesheet" href="event_container.css">
</head>
<body>
    <nav>
        <div class="nav-left">
          <img src="greetings/umdc-logo.png" alt="Logo" class="logo">
        </div>
        <div class="nav-center">
          <a href="#home" onclick="home()">Home</a>
          <a href="GMITSmembers.php">Members</a>
          <a href="#about" onclick="about()">About</a>
        </div>
        <div class="nav-right">
          <a href="#profile" onclick="profile()">Profile</a>
        </div>
    </nav>

    <div class="header-container">
        <div class="header-main">
            <h2>Create event</h2>

            <div class="org-profile">
                <img class="org_img" src="orgprofile/GMITS.jpg">
                <h4>GMITS</h4>
            </div>

            <div class="event-details">
                <h3>Title:</h3>
                <input type="text">
            </div>
            <div class="edit-docs">
                <h2>Click to Edit Document</h2>
                <button onclick="loadDoc('docs/sample.docx')">Sample.docx</button>
                <button onclick="loadDoc('docs/sample2.docx')">Sample.docx</button> 
            </div>
            
        </div>

        <div class="editor-container">
            <textarea id="editor"></textarea>
            <button onclick="saveDoc()">Save Changes</button>
        </div>
    </div>

    <script>
        // Init TinyMCE
        tinymce.init({
            selector: '#editor',
            height: 500
        });

        function loadDoc(docName) {
            // Check if there's a saved version
            const savedContent = localStorage.getItem(docName);

            if (savedContent) {
                tinymce.get('editor').setContent(savedContent);
            } else {
                // Load original .docx from server
                fetch(docName)
                    .then(res => res.arrayBuffer())
                    .then(arrayBuffer => {
                        return mammoth.convertToHtml({ arrayBuffer: arrayBuffer });
                    })
                    .then(result => {
                        tinymce.get('editor').setContent(result.value);
                    })
                    .catch(err => {
                        alert("Error loading document: " + err.message);
                    });
            }

            localStorage.setItem("currentDoc", docName);
        }
        function saveDoc() {
            const currentDoc = localStorage.getItem("currentDoc");
            if (!currentDoc) {
                alert("No document loaded.");
                return;
            }

            const content = tinymce.get('editor').getContent();
            localStorage.setItem(currentDoc, content);
            alert("Changes saved!");
        }
    </script>
</body>
</html>