<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Smart Form</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        :root { --rk-red: #ff4d4d; --rk-dark: #050505; }
        body { 
            background: var(--rk-dark); 
            background-image: radial-gradient(circle at 50% 50%, #1a0505 0%, #050505 100%);
            font-family: 'Inter', sans-serif; color: #fff; min-height: 100vh; padding: 40px;
        }

        .glass-card { 
            background: rgba(255, 255, 255, 0.03); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 16px; padding: 30px; 
        }

        /* Phone Contact UI Styling */
        .contact-item {
            display: flex; align-items: center; padding: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            cursor: pointer; transition: 0.2s;
        }
        .contact-item:hover { background: rgba(255, 77, 77, 0.1); }
        
        .avatar {
            width: 45px; height: 45px; background: var(--rk-red);
            color: white; border-radius: 50%; display: flex;
            align-items: center; justify-content: center;
            font-weight: bold; margin-right: 15px; font-family: 'Orbitron';
            box-shadow: 0 0 10px rgba(255, 77, 77, 0.3);
        }

        .contact-info { flex-grow: 1; text-align: left; }
        .contact-name { font-weight: 600; color: #fff; margin-bottom: 0; font-size: 1rem; }
        .contact-sub { font-size: 0.75rem; color: #777; }

        #contactSearch {
            background: #111; border: 1px solid #333;
            color: #fff; border-radius: 10px; padding: 12px 20px;
            margin-bottom: 15px; width: 100%;
        }

        .form-control { background: #111 !important; border: 1px solid #333 !important; color: #fff !important; }
        .form-label { font-family: 'Orbitron'; font-size: 0.7rem; color: #777; }
            :root {
}
        body { font-family: \"Inter\", sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Regular.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Regular.ttf") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Bold.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Bold.ttf") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="glass-card">
                <h4 class="mb-4" style="font-family: 'Orbitron';">RENTAL <span class="text-danger">ENTRY</span></h4>
                
                <div class="mb-3">
                    <label class="form-label">Customer Name</label>
                    <div class="input-group">
                        <input type="text" id="target_name" class="form-control" placeholder="Full Name">
                        <button class="btn btn-danger" onclick="openPhoneBook()">
                            <i class="fa fa-address-book"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" id="target_phone" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">License Number</label>
                    <input type="text" id="target_license" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea id="target_address" class="form-control" rows="2"></textarea>
                </div>
                
                <button class="btn btn-danger w-100 fw-bold mt-3" style="font-family: 'Orbitron';">CONFIRM RENTAL</button>
            </div>
        </div>
    </div>
</div>

<script>
let contactData = [];

async function openPhoneBook() {
    // 1. Fetch the customers from database
    const response = await fetch('get_contacts.php');
    contactData = await response.json();

    // 2. Show the Searchable List
    Swal.fire({
        title: '<span style="font-family:Orbitron; color:#fff; font-size: 1rem;">SELECT CONTACT</span>',
        html: `
            <input type="text" id="contactSearch" placeholder="Search by name..." oninput="doSearch(this.value)">
            <div id="phoneList" style="max-height: 400px; overflow-y: auto; margin-top: 10px;">
                ${generateListHTML(contactData)}
            </div>
        `,
        background: '#0a0a0a',
        showConfirmButton: false,
        showCloseButton: true,
        width: '450px'
    });
}

function generateListHTML(list) {
    if (list.length === 0) return '<div class="py-4 text-muted">No contacts found.</div>';
    
    return list.map((person, login) => {
        // Create an object string to pass to the selection function
        const personString = JSON.stringify(person).replace(/'/g, "&apos;");
        const firstLetter = person.customer_name.charAt(0).toUpperCase();
        
        return `
            <div class="contact-item" onclick='selectThisContact(${personString})'>
                <div class="avatar">${firstLetter}</div>
                <div class="contact-info">
                    <div class="contact-name">${person.customer_name}</div>
                    <div class="contact-sub">ID: ${person.license_no} | ${person.contact_number}</div>
                </div>
                <i class="fa fa-plus-circle text-danger"></i>
            </div>
        `;
    }).join('');
}

function doSearch(val) {
    const filtered = contactData.filter(p => 
        p.customer_name.toLowerCase().includes(val.toLowerCase())
    );
    document.getElementById('phoneList').innerHTML = generateListHTML(filtered);
}

function selectThisContact(person) {
    // Auto-input into the form
    document.getElementById('target_name').value = person.customer_name;
    document.getElementById('target_phone').value = person.contact_number;
    document.getElementById('target_license').value = person.license_no;
    document.getElementById('target_address').value = person.address;
    
    Swal.close();
    
    // Nice toast notification
    Swal.fire({
        toast: true, position: 'top-end', icon: 'success', 
        title: 'Contact Loaded', showConfirmButton: false, 
        timer: 1500, background: '#111', color: '#fff'
    });
}
</script>

</body>
</html>












