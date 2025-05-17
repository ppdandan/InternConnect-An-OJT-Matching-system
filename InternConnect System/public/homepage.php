<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InternConnect | Internship Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/styles.css">
    
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-light: #3b82f6;
            --secondary: #0ea5e9;
            --accent: #f59e0b;
            --light: #f8fafc;
            --dark: #1e293b;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray: #94a3b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 40px;
            margin-right: 10px;
        }

        .logo h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .nav-menu {
            display: flex;
            list-style: none;
        }

        .nav-menu li {
            margin-left: 30px;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-menu a:hover {
            color: var(--primary-light);
        }

        .auth-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-outline {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background-color: var(--primary-light);
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--dark);
        }

        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .hero h2 {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .hero p {
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto 30px;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }

        .btn-light {
            background-color: white;
            color: var(--primary);
        }

        .btn-light:hover {
            background-color: var(--light);
        }

        /* Features Section */
        .features {
            padding: 80px 0;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h3 {
            font-size: 32px;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .section-header p {
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            padding: 30px;
            transition: transform 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            background-color: rgba(59, 130, 246, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .feature-icon i {
            font-size: 24px;
            color: var(--primary-light);
        }

        .feature-card h4 {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--dark);
        }

        .feature-card p {
            color: var(--gray);
        }

        /* Featured Internships */
        .internships {
            background-color: #f1f5f9;
            padding: 80px 0;
        }

        .internship-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .internship-card {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .internship-image {
            height: 160px;
            background-color: #ddd;
            background-position: center;
            background-size: cover;
        }

        .internship-content {
            padding: 20px;
        }

        .company-logo {
            width: 50px;
            height: 50px;
            background-color: white;
            border-radius: 5px;
            margin-top: -25px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .company-logo img {
            max-width: 40px;
            max-height: 40px;
        }

        .internship-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .company-name {
            color: var(--primary-light);
            font-weight: 500;
            margin-bottom: 10px;
        }

        .internship-details {
            display: flex;
            flex-wrap: wrap;
            margin-top: 15px;
            gap: 15px;
        }

        .internship-detail {
            display: flex;
            align-items: center;
            color: var(--gray);
            font-size: 14px;
        }

        .internship-detail i {
            margin-right: 5px;
        }

        .bookmark-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .internship-card-wrapper {
            position: relative;
        }

        /* Stats Section */
        .stats {
            padding: 60px 0;
            background-color: var(--primary);
            color: white;
        }

        .stats-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 20px;
        }

        .stat-number {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 16px;
            opacity: 0.8;
        }

        /* Testimonials */
        .testimonials {
            padding: 80px 0;
        }

        .testimonial-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .testimonial {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .testimonial-content {
            font-style: italic;
            margin-bottom: 20px;
            color: var(--dark);
        }

        .testimonial-author {
            display: flex;
            align-items: center;
        }

        .author-image {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #ddd;
            margin-right: 15px;
        }

        .author-info h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .author-info p {
            font-size: 14px;
            color: var(--gray);
        }

        /* Announcements */
        .announcements {
            padding: 80px 0;
            background-color: #f1f5f9;
        }

        .announcement-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .announcement-card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .announcement-date {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 10px;
        }

        .announcement-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .announcement-content {
            margin-bottom: 15px;
        }

        /* CTA Section */
        .cta {
            padding: 80px 0;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
            color: white;
            text-align: center;
        }

        .cta h3 {
            font-size: 32px;
            margin-bottom: 20px;
        }

        .cta p {
            max-width: 600px;
            margin: 0 auto 30px;
            font-size: 18px;
        }

        /* Footer */
        footer {
            background-color: var(--dark);
            color: white;
            padding: 60px 0 20px;
        }

        .footer-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-column {
            flex: 1;
            min-width: 200px;
        }

        .footer-column h4 {
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--light);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: var(--gray);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: white;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--gray);
            font-size: 14px;
        }

        .social-icons {
            display: flex;
            gap: 15px;
        }

        .social-icons a {
            color: var(--gray);
            font-size: 18px;
            transition: color 0.3s;
        }

        .social-icons a:hover {
            color: white;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .nav-menu {
                display: none;
            }

            .mobile-menu-btn {
                display: block;
            }

            .hero h2 {
                font-size: 36px;
            }
        }

        @media (max-width: 768px) {
            .hero {
                padding: 60px 0;
            }

            .hero h2 {
                font-size: 32px;
            }

            .hero p {
                font-size: 16px;
            }

            .hero-buttons {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }

            .section-header h3 {
                font-size: 28px;
            }

            .stats-container {
                flex-direction: column;
            }

            .footer-content {
                flex-direction: column;
                gap: 30px;
            }
        }

        @media (max-width: 576px) {
            .header-container {
                flex-wrap: wrap;
            }

            .auth-buttons {
                margin-top: 15px;
                width: 100%;
                justify-content: center;
            }

            .hero h2 {
                font-size: 28px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .internship-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <div class="logo">
                
                <h1>InternConnect</h1>
            </div>
            
            <ul class="nav-menu">
                <li><a href="#">Home</a></li>
                <li><a href="login.php">Find Internships</a></li>
                <li><a href="login.php">Resources</a></li>
                <li><a href="login.php">Journal</a></li>
                <li><a href="#">About</a></li>
                <li><a href="#">Contact</a></li>
            </ul>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="auth-buttons">
                <a href="login.php" class="btn btn-outline">Log In</a>
                <a href="registration.php" class="btn btn-primary">Sign Up</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h2>Streamline Your OJT Journey</h2>
            <p>InternConnect helps students find, apply for, and manage internships with ease while providing coordinators with powerful tools to monitor progress.</p>
            <div class="hero-buttons">
                <a href="#" class="btn btn-light">Find Internships</a>
                <a href="#" class="btn btn-outline">Learn More</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="section-header">
                <h3>Platform Features</h3>
                <p>Everything you need to make your OJT experience smooth and successful</p>
            </div>
            
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h4>Smart Internship Search</h4>
                    <p>Find the perfect internship with advanced filters for industry, location, and requirements.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h4>Digital Journal System</h4>
                    <p>Keep track of your progress with our structured online journal system for easy reporting.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Progress Tracking</h4>
                    <p>Monitor OJT hours, skill development, and overall progress in real-time.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h4>Feedback System</h4>
                    <p>Receive and provide structured feedback for continuous improvement.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h4>Resource Hub</h4>
                    <p>Access comprehensive OJT preparation resources and guides.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h4>Notifications</h4>
                    <p>Stay updated with important announcements and application status changes.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Internships -->
    <section class="internships">
        <div class="container">
            <div class="section-header">
                <h3>Featured Internship Opportunities</h3>
                <p>Discover exciting OJT positions across various industries</p>
            </div>
            
            <div class="internship-grid">
                <div class="internship-card-wrapper">
                    <div class="internship-card">
                        <div class="internship-image" style="background-image: url('/api/placeholder/300/160')"></div>
                        <div class="internship-content">
                            <div class="company-logo">
                                <img src="/api/placeholder/40/40" alt="Tech Solutions">
                            </div>
                            <h3 class="internship-title">Web Development Intern</h3>
                            <p class="company-name">Tech Solutions Inc.</p>
                            <p>Gain hands-on experience in frontend and backend development with a leading tech company.</p>
                            <div class="internship-details">
                                <span class="internship-detail"><i class="fas fa-map-marker-alt"></i> Makati City</span>
                                <span class="internship-detail"><i class="fas fa-clock"></i> Full-time</span>
                                <span class="internship-detail"><i class="fas fa-dollar-sign"></i> Paid</span>
                            </div>
                        </div>
                    </div>
                    <button class="bookmark-btn"><i class="far fa-bookmark"></i></button>
                </div>
                
                <div class="internship-card-wrapper">
                    <div class="internship-card">
                        <div class="internship-image" style="background-image: url('/api/placeholder/300/160')"></div>
                        <div class="internship-content">
                            <div class="company-logo">
                                <img src="/api/placeholder/40/40" alt="Digital Media">
                            </div>
                            <h3 class="internship-title">Digital Marketing Assistant</h3>
                            <p class="company-name">Digital Media Group</p>
                            <p>Learn social media management, content creation and digital marketing analytics.</p>
                            <div class="internship-details">
                                <span class="internship-detail"><i class="fas fa-map-marker-alt"></i> Quezon City</span>
                                <span class="internship-detail"><i class="fas fa-clock"></i> Part-time</span>
                                <span class="internship-detail"><i class="fas fa-dollar-sign"></i> Paid</span>
                            </div>
                        </div>
                    </div>
                    <button class="bookmark-btn"><i class="far fa-bookmark"></i></button>
                </div>
                
                <div class="internship-card-wrapper">
                    <div class="internship-card">
                        <div class="internship-image" style="background-image: url('/api/placeholder/300/160')"></div>
                        <div class="internship-content">
                            <div class="company-logo">
                                <img src="/api/placeholder/40/40" alt="Finance Plus">
                            </div>
                            <h3 class="internship-title">Finance Analyst Intern</h3>
                            <p class="company-name">Finance Plus Corp</p>
                            <p>Develop financial analysis skills and gain experience in a corporate environment.</p>
                            <div class="internship-details">
                                <span class="internship-detail"><i class="fas fa-map-marker-alt"></i> BGC, Taguig</span>
                                <span class="internship-detail"><i class="fas fa-clock"></i> Full-time</span>
                                <span class="internship-detail"><i class="fas fa-dollar-sign"></i> Paid</span>
                            </div>
                        </div>
                    </div>
                    <button class="bookmark-btn"><i class="far fa-bookmark"></i></button>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px;">
                <a href="#" class="btn btn-primary">View All Opportunities</a>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container stats-container">
            <div class="stat-item">
                <div class="stat-number">50+</div>
                <div class="stat-label">Partner Companies</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">2,500+</div>
                <div class="stat-label">Successful Placements</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">90%</div>
                <div class="stat-label">Satisfaction Rate</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">50+</div>
                <div class="stat-label">Industries Covered</div>
            </div>
        </div>
    </section>

    <!-- Announcements -->
    <section class="announcements">
        <div class="container">
            <div class="section-header">
                <h3>Latest Announcements</h3>
                <p>Stay updated with important OJT-related news and deadlines</p>
            </div>
            
            <div class="announcement-list">
                <div class="announcement-card">
                    <div class="announcement-date">May 01, 2025</div>
                    <h4 class="announcement-title">Summer OJT Application Deadline Extended</h4>
                    <p class="announcement-content">The deadline for Summer 2025 OJT applications has been extended to May 15. Make sure to complete your applications before the new deadline.</p>
                    <a href="#" class="btn btn-outline">Read More</a>
                </div>
                
                <div class="announcement-card">
                    <div class="announcement-date">April 28, 2025</div>
                    <h4 class="announcement-title">New Companies Added to Partner Network</h4>
                    <p class="announcement-content">We're excited to announce 15 new companies joining our partner network, offering opportunities in game development, data science, and digital marketing.</p>
                    <a href="#" class="btn btn-outline">Read More</a>
                </div>
                
                <div class="announcement-card">
                    <div class="announcement-date">April 20, 2025</div>
                    <h4 class="announcement-title">Resume Workshop: Prepare for OJT Applications</h4>
                    <p class="announcement-content">Join our resume workshop on May 5 to learn how to create an impressive resume and portfolio for your OJT applications.</p>
                    <a href="#" class="btn btn-outline">Read More</a>
                </div>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="container">
            <h3>Ready to Start Your OJT Journey?</h3>
            <p>Create an account today and take the first step towards a successful on-the-job training experience.</p>
            <a href="config/Registration.php" class="btn btn-light">Sign Up Now</a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <div class="logo" style="margin-bottom: 20px;">
                        <img src="/api/placeholder/40/40" alt="InternConnect Logo">
                        <h1>InternConnect</h1>
                    </div>
                    <p>Your comprehensive platform for OJT application, monitoring, and evaluation.</p>
                    <div class="social-icons" style="margin-top: 20px;">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="homepage.php">Home</a></li>
                        <li><a href="company.php">Find Internships</a></li>
                        <li><a href="resources.php">Resources</a></li>
                        <li><a href="#">Journal</a></li>
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Student Resources</h4>
                    <ul class="footer-links">
                        <li><a href="#">OJT Guidelines</a></li>
                        <li><a href="#">Resume Tips</a></li>
                        <li><a href="#">Interview Preparation</a></li>
                        <li><a href="#">Journal Templates</a></li>
                        <li><a href="#">FAQs</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Contact Information</h4>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> City College of Angeles, Pampanga</li>
                        <li><i class="fas fa-phone"></i> +63 (2) 8123 4567</li>
                        <li><i class="fas fa-envelope"></i> support@internconnect.edu.ph</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 InternConnect. All rights reserved. | CCA Internship Management System</p>
            </div>
        </div>
    </footer>
    </body>
</html>            