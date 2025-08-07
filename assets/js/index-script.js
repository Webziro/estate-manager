let slideIndex = 1;
let slideInterval;
let isPaused = false;

// Initialize the slideshow
showSlides(slideIndex);
startSlideshow();

function startSlideshow() {
    // Clear any existing interval
    if (slideInterval) {
        clearInterval(slideInterval);
    }
    
    // Set new interval to advance slides every 5 seconds
    slideInterval = setInterval(() => {
        if (!isPaused) {
            moveSlide(1);
        }
    }, 5000);
}

function moveSlide(n) {
    showSlides(slideIndex += n);
}

function currentSlide(n) {
    showSlides(slideIndex = n);
}

function showSlides(n) {
    const slides = document.querySelectorAll('.testimonial-card');
    const dots = document.querySelectorAll('.dot');
    
    if (n > slides.length) {slideIndex = 1}
    if (n < 1) {slideIndex = slides.length}
    
    const slideWidth = slides[0].offsetWidth;
    const slideContainer = document.querySelector('.testimonials-slide');
    slideContainer.style.transform = `translateX(-${(slideIndex - 1) * slideWidth}px)`;
    
    dots.forEach(dot => dot.classList.remove('active'));
    dots[slideIndex - 1].classList.add('active');
}

function toggleNavbar() {
    const navbarMenu = document.getElementById('navbarMenu');
    const navbarToggler = document.querySelector('.navbar-toggler');
    
    navbarMenu.classList.toggle('active');
    navbarToggler.classList.toggle('active');
}

function toggleDropdown(button) {
    const dropdown = button.nextElementSibling;
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.matches('.nav-dropdown-btn')) {
        const dropdowns = document.querySelectorAll('.nav-dropdown-content');
        dropdowns.forEach(dropdown => {
            dropdown.style.display = 'none';
        });
    }
});

// Add event listeners for the testimonials carousel
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.querySelector('.testimonials-carousel');
    const prevBtn = document.querySelector('.carousel-btn.prev');
    const nextBtn = document.querySelector('.carousel-btn.next');
    const dots = document.querySelectorAll('.dot');
    
    // Pause slideshow when mouse enters the carousel
    carousel.addEventListener('mouseenter', function() {
        isPaused = true;
    });
    
    // Resume slideshow when mouse leaves the carousel
    carousel.addEventListener('mouseleave', function() {
        isPaused = false;
    });
    
    // Pause slideshow when clicking on navigation buttons
    prevBtn.addEventListener('mousedown', function() {
        isPaused = true;
    });
    
    nextBtn.addEventListener('mousedown', function() {
        isPaused = true;
    });
    
    // Resume slideshow when releasing navigation buttons
    prevBtn.addEventListener('mouseup', function() {
        isPaused = false;
    });
    
    nextBtn.addEventListener('mouseup', function() {
        isPaused = false;
    });
    
    // Pause slideshow when clicking on dots
    dots.forEach(dot => {
        dot.addEventListener('mousedown', function() {
            isPaused = true;
        });
        
        dot.addEventListener('mouseup', function() {
            isPaused = false;
        });
    });
});