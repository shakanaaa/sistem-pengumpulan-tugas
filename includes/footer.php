</div>

    <!-- Footer -->
    <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Sistem Tugas Online</h5>
                    <p class="mb-0">Platform pembelajaran digital untuk siswa berprestasi</p>
                    <div class="mt-3 social-links">
                        <a href="#" class="text-white me-3 social-link" data-bs-toggle="tooltip" title="Facebook">
                            <i class="bi bi-facebook"></i>
                        </a>
                        <a href="#" class="text-white me-3 social-link" data-bs-toggle="tooltip" title="Twitter">
                            <i class="bi bi-twitter"></i>
                        </a>
                        <a href="#" class="text-white me-3 social-link" data-bs-toggle="tooltip" title="Instagram">
                            <i class="bi bi-instagram"></i>
                        </a>
                        <a href="#" class="text-white social-link" data-bs-toggle="tooltip" title="YouTube">
                            <i class="bi bi-youtube"></i>
                        </a>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0 copyright">&copy; 2024 Sistem Tugas Online. All rights reserved.</p>
                    <p class="mb-0 made-with">Made with <i class="bi bi-heart-fill text-danger heart-icon"></i> by Your Team</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript Files -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    
    <!-- Initialize tooltips and animations -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
            
            // Add animation to heart icon
            const heartIcon = document.querySelector('.heart-icon');
            if (heartIcon) {
                setInterval(() => {
                    heartIcon.classList.add('heart-beat');
                    setTimeout(() => {
                        heartIcon.classList.remove('heart-beat');
                    }, 1000);
                }, 3000);
            }
            
            // Add hover effect to social links
            const socialLinks = document.querySelectorAll('.social-link');
            socialLinks.forEach(link => {
                link.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.2)';
                });
                
                link.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
    
    <style>
        /* Footer specific styles */
        footer {
            background: var(--dark-gradient);
            color: white;
            padding: 50px 0;
            margin-top: auto;
            position: relative;
            overflow: hidden;
        }
        
        footer::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        footer h5 {
            font-weight: 600;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        footer p, footer a {
            position: relative;
            z-index: 1;
            color: rgba(255, 255, 255, 0.8);
            transition: var(--transition);
        }
        
        footer a:hover {
            color: white;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
        }
        
        .social-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }
        
        .social-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px) scale(1.2);
        }
        
        .social-link i {
            font-size: 1.2rem;
        }
        
        .copyright, .made-with {
            margin-bottom: 5px;
        }
        
        .heart-icon {
            color: #ef4444 !important;
            display: inline-block;
        }
        
        @keyframes heartBeat {
            0% { transform: scale(1); }
            25% { transform: scale(1.2); }
            50% { transform: scale(1); }
            75% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        .heart-beat {
            animation: heartBeat 1s ease-in-out;
        }
    </style>
</body>
</html>