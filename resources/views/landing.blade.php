<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEARNOVA++ - LMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
    <div class="scroll-progress"></div>

    <header class="header">
        <div class="header-container">
            <div class="header-content">
                <div class="logo">
                    <img src="images/learnovalogo.png" alt="IMNHS Logo">
                    <div class="logo-text">
                        <h1>LEARNOVA++</h1>
                        <p class="logo-subtitle">LMS With AI-Driven Insights</p>
                    </div>
                </div>
                <nav class="nav-desktop">
                    <a href="#footer">About</a>
                    <a href="{{ route('login') }}" class="login-btn">Login</a>
                </nav>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <!-- CAMPUS LOGO AND SCHOOL NAME - PLACED AT TOP LEFT OF THE HEADLINE "Empower your institution with LEARNOVA++" (OUTSIDE HEADER) -->
                <div class="top-left-campus">
                    <img src="images/CAMPUSLOGO.png" alt="Inosloban-Marawoy Integrated NHS Logo" class="campus-icon-img" onerror="this.onerror=null; this.src='https://placehold.co/48x48/32418C/white?text=IMNHS'">
                    <span class="campus-text">Inosloban-Marawoy Integrated NHS</span>
                </div>
                
                <h2>Empower your institution with LEARNOVA++</h2>
                <p>Manage academic years (with semester tracking), oversee faculty accounts, control enrollment status, auto-archive completed terms, and centralize all educational files in one secure repository.</p>
                <div class="hero-buttons">
                    <a href="manual/NU LIPA DRIVE USER_S MANUAL.pdf" target="_blank" class="hero-btn primary">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                        Manual
                    </a>
                    <button class="hero-btn secondary" id="contactBtn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 00-3-3.87"></path><path d="M16 3.13a4 4 0 010 7.75"></path></svg>
                        Contact Us
                    </button>
                </div>
            </div>
            <div class="features-grid">
                <div class="feature-card"><div class="feature-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"></path><polyline points="14,2 14,8 20,8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg></div><h3>Document Management</h3><p>Organize and access your academic documents, assignments, and course materials with ease and efficiency.</p></div>
                <div class="feature-card"><div class="feature-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></div><h3>Activity Analytics</h3><p>Track system usage with real-time insights. Monitor the most active professors, departments, and programs.</p></div>
                <div class="feature-card"><div class="feature-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 00-3-3.87"></path><path d="M16 3.13a4 4 0 010 7.75"></path></svg></div><h3>24/7 Support</h3><p>Get help from our dedicated IT support team whenever you need assistance with the repository system.</p></div>
            </div>
        </div>
    </section>

    <main class="main">
        <div class="announcements-container">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0112 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M13.73 21a2 2 0 01-3.46 0"></path></svg>
                        Latest Announcements
                    </div>
                </div>
                <div class="card-content">
                    <div class="announcements-list">
                        <div class="no-announcements">
                            <div class="no-announcements-icon">
                                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 8a6 6 0 0112 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M13.73 21a2 2 0 01-3.46 0"></path></svg>
                            </div>
                            <h3>No Announcements Available</h3>
                            <p>There are currently no announcements to display. Check back later for updates from the university administration.</p>
                        </div>
                    </div>
                    <div class="view-all-btn">
                        <button onclick="viewAllAnnouncements()">View All Announcements</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer" id="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>About LEARNOVA++</h3>
                    <p>LEARNOVA++ is the official learning repository and management system of Inosloban-Marawoy Integrated National High School (IMNHS), providing centralized access to academic resources, assessments, and AI-driven academic support.</p>
                    <div class="contact-info">
                        <div class="contact-item"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 11a3 3 0 106 0"></path><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg><span>Marawoy, Lipa City, Batangas</span></div>
                        <div class="contact-item"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"></path></svg><span>(043) 404-1480</span></div>
                        <div class="contact-item"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg><span>301491@deped.gov.ph</span></div>
                    </div>
                </div>
                <div class="footer-section">
                    <h3>Quick Access</h3>
                    <button class="footer-btn" id="quickLinksBtn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"></path></svg>Quick Links</button>
                    <button class="footer-btn" id="resourcesBtn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"></path><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"></path></svg>Resources</button>
                </div>
                <div class="footer-section">
                    <h3>Connect With Us</h3>
                    <p>Stay updated with the latest news and announcements from IMNHS.</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/IMINHS301491/" target="_blank"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
                    </div>
                </div>
            </div>
            <div class="footer-separator"></div>
            <div class="footer-bottom">
                <div class="footer-bottom-text">© 2026 LEARNOVA. All rights reserved.</div>
            </div>
        </div>
    </footer>

   <div class="snow-container" id="snowContainer"></div><div class="leaves-container" id="leavesContainer"></div><div class="flowers-container" id="flowersContainer"></div><div class="sun-container" id="sunContainer"></div>
    <a href="#" class="fab" id="backToTop"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5,12 12,5 19,12"></polyline></svg></a>

    <div class="modal" id="contactModal"><div class="modal-content"><div class="modal-header"><h3>Contact Information</h3><button class="modal-close" id="closeContactModal">&times;</button></div><div class="modal-body"><div class="contact-info-modal"><div class="contact-item-modal"><svg class="contact-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"></path><circle cx="12" cy="10" r="3"></circle></svg><div class="contact-details"><h4>Address</h4><p>Marawoy, Lipa City, Batangas</p></div></div><div class="contact-item-modal"><svg class="contact-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"></path></svg><div class="contact-details"><h4>Contact Number</h4><p>(043) 404-1480</p></div></div><div class="contact-item-modal"><svg class="contact-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg><div class="contact-details"><h4>Email</h4><p>301491@deped.gov.ph</p></div></div></div></div></div></div>

<div class="modal" id="quickLinksModal"><div class="modal-content"><div class="modal-header"><h3>Quick Links</h3><button class="modal-close" id="closeQuickLinksModal">&times;</button></div><div class="modal-body"><ul class="modal-links"><li class="modal-link-item" data-modal="aboutModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg>About</a></li><li class="modal-link-item"><a href="{{ route('login') }}"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"></path><polyline points="10,17 15,12 10,7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>Login</a></li><li class="modal-link-item" data-modal="supportModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>Support</a></li><li class="modal-link-item" data-modal="privacyModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0110 0v4"></path></svg>Privacy Policy</a></li><li class="modal-link-item" data-modal="termsModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"></path><polyline points="14,2 14,8 20,8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>Terms of Service</a></li></ul></div></div></div>

<div class="modal" id="resourcesModal"><div class="modal-content"><div class="modal-header"><h3>Resources</h3><button class="modal-close" id="closeResourcesModal">&times;</button></div><div class="modal-body"><ul class="modal-links"><li class="modal-link-item" data-modal="userGuideModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"></path><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"></path></svg>User Guide</a></li><li class="modal-link-item" data-modal="faqModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>FAQ</a></li><li class="modal-link-item" data-modal="announcementsModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0112 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M13.73 21a2 2 0 01-3.46 0"></path></svg>Announcements</a></li><li class="modal-link-item" data-modal="systemStatusModal"><a href="#"><svg class="modal-link-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>System Status</a></li></ul></div></div></div>

<div class="modal" id="aboutModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>About LEARNOVA++</h3>
            <button class="modal-close" id="closeAboutModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Welcome to LEARNOVA++</h4>
            <p>LEARNOVA++ is the official learning repository and management system of Inosloban-Marawoy Integrated National High School (IMNHS), designed to provide an intelligent and centralized platform for students, educators, and the school principal.</p>
            <p>Our mission is to enhance the academic experience by offering a unified environment where users can:</p>
            <ul>
                <li>Access and organize learning materials by subject and grade level</li>
                <li>Submit and manage assignments and assessments securely</li>
                <li>Track academic progress and receive personalized study recommendations</li>
                <li>Request faculty mentoring based on AI-identified learning gaps</li>
            </ul>
            <p>The system is developed and maintained to ensure reliability, academic integrity, and accessibility for all users of IMNHS.</p>
        </div>
    </div>
</div>

<div class="modal" id="supportModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Support Services</h3>
            <button class="modal-close" id="closeSupportModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Technical Support</h4>
            <p>For any issues or concerns related to the LEARNOVA LMS system, please reach out to the development team for assistance.</p>
            <h4>Support Hours</h4>
            <ul>
                <li>Monday - Friday: 8:00 AM - 5:00 PM</li>
                <li>Saturday: 8:00 AM - 12:00 PM</li>
                <li>Emergency support available 24/7 for critical system issues</li>
            </ul>
            <h4>How to Get Help</h4>
            <ul>
                <li>Coordinate with the school Principal or Assistant Principal</li>
                <li>Call: (043) 404-1480</li>
                <li>Email: 301491@deped.gov.ph</li>
                <li>Submit a support ticket through the system dashboard</li>
            </ul>
        </div>
    </div>
</div>

<div class="modal" id="privacyModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Privacy Policy</h3>
            <button class="modal-close" id="closePrivacyModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Data Protection Commitment</h4>
            <p>IMNHS is committed to protecting the privacy and security of your personal information.</p>
            <h4>Information We Collect</h4>
            <ul>
                <li>Personal identification information (name, student/faculty/principal ID)</li>
                <li>Academic records and documents</li>
                <li>System usage data and analytics</li>
                <li>Contact information for account management</li>
            </ul>
            <h4>How We Use Your Information</h4>
            <ul>
                <li>To provide and maintain the repository service</li>
                <li>To personalize your user experience</li>
                <li>To improve our services and system performance</li>
                <li>To communicate important announcements and updates</li>
            </ul>
            <p>For the complete privacy policy document, please contact 301491@deped.gov.ph.</p>
        </div>
    </div>
</div>

<div class="modal" id="termsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Terms of Service</h3>
            <button class="modal-close" id="closeTermsModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Acceptable Use Policy</h4>
            <p>By using the LEARNOVA LMS system, you agree to comply with these terms of service and all applicable educational institution policies.</p>
            <h4>User Responsibilities</h4>
            <ul>
                <li>Use the system only for academic purposes</li>
                <li>Maintain the confidentiality of your account credentials</li>
                <li>Respect copyright and intellectual property rights</li>
                <li>Do not upload malicious software or inappropriate content</li>
                <li>Report any security concerns immediately</li>
            </ul>
            <h4>System Usage Guidelines</h4>
            <ul>
                <li>Storage limits apply based on user role</li>
                <li>Regular backups are performed by the system administrators</li>
                <li>System maintenance may occur during off-peak hours</li>
                <li>Unauthorized access or use is strictly prohibited</li>
            </ul>
            <p>Violation of these terms may result in account suspension or disciplinary action.</p>
        </div>
    </div>
</div>

<div class="modal" id="userGuideModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>User Guide</h3>
            <button class="modal-close" id="closeUserGuideModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Getting Started with LEARNOVA++</h4>
            <p>Welcome to the LEARNOVA++ user guide. This section will help you navigate and utilize the repository system effectively.</p>
            <h4>Basic Functions</h4>
            <ul>
                <li><strong>Uploading Files:</strong> Drag and drop files or use the upload button</li>
                <li><strong>Organizing Content:</strong> Create folders and subfolders for better organization</li>
                <li><strong>Sharing Files:</strong> Share documents with specific users or groups</li>
                <li><strong>Search Function:</strong> Use keywords to quickly find your files</li>
            </ul>
            <h4>Advanced Features</h4>
            <ul>
                <li><strong>Version Control:</strong> Track changes and restore previous versions</li>
                <li><strong>Collaboration Tools:</strong> Work simultaneously on documents</li>
                <li><strong>Mobile Access:</strong> Access your files from our mobile app</li>
                <li><strong>Security Settings:</strong> Set permissions and access controls</li>
            </ul>
            <p>For detailed tutorials, please visit our help center or contact the school Principal or Assistant Principal.</p>
        </div>
    </div>
</div>

<div class="modal" id="faqModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Frequently Asked Questions</h3>
            <button class="modal-close" id="closeFaqModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Common Questions</h4>
            <p><strong>Q: How do I reset my password?</strong><br>A: Click on "Forgot Password" on the login page and follow the instructions sent to your registered email.</p>
            <p><strong>Q: What is my storage limit?</strong><br>A: Students have 5GB, faculty members have 20GB. Additional storage can be requested through the IT department.</p>
            <p><strong>Q: Can I access my files offline?</strong><br>A: Yes, you can mark files for offline access in the mobile app.</p>
            <p><strong>Q: What file types are supported?</strong><br>A: All common file types including documents, presentations, spreadsheets, images, and PDFs.</p>
            <p><strong>Q: How long are deleted files kept?</strong><br>A: Deleted files are kept for 30 days before permanent deletion.</p>
        </div>
    </div>
</div>

<div class="modal" id="announcementsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>System Announcements</h3>
            <button class="modal-close" id="closeAnnouncementsModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Stay Informed</h4>
            <p>This section contains important announcements about the LEARNOVA LMS system.</p>
            <h4>Recent Updates</h4>
            <ul>
                <li><strong>September 15, 2025:</strong> Scheduled maintenance from 10:00 PM to 2:00 AM</li>
                <li><strong>September 12, 2025:</strong> New file sharing features now available</li>
                <li><strong>September 10, 2025:</strong> Mobile app update released</li>
                <li><strong>September 8, 2025:</strong> Increased storage limits for all faculty members</li>
            </ul>
            <h4>Upcoming Changes</h4>
            <ul>
                <li>Two-factor authentication will be implemented next month</li>
                <li>New collaboration tools coming in the next update</li>
                <li>System interface refresh planned for end of semester</li>
            </ul>
        </div>
    </div>
</div>

<div class="modal" id="systemStatusModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>System Status</h3>
            <button class="modal-close" id="closeSystemStatusModal">&times;</button>
        </div>
        <div class="modal-body content-modal-body">
            <h4>Current System Status: <span style="color: #4ade80;">Operational</span></h4>
            <p>All systems are functioning normally. No ongoing issues reported.</p>
            <h4>Component Status</h4>
            <ul>
                <li><strong>File Storage:</strong> Operational</li>
                <li><strong>User Authentication:</strong> Operational</li>
                <li><strong>Mobile App:</strong> Operational</li>
                <li><strong>Backup Systems:</strong> Operational</li>
                <li><strong>Network Connectivity:</strong> Operational</li>
            </ul>
            <h4>Performance Metrics</h4>
            <ul>
                <li>Uptime this month: 99.98%</li>
                <li>Average response time: 120ms</li>
                <li>Storage utilization: 67%</li>
            </ul>
        </div>
    </div>
</div>

    <script src="{{ asset('js/landing.js') }}"></script>
</body>
</html>
