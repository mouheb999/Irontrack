// Fade in animations for statistics page
document.addEventListener('DOMContentLoaded', () => {
    // Add fade-in class to elements
    const fadeElements = document.querySelectorAll('.fade-in');
    fadeElements.forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        el.style.transitionDelay = `${index * 0.1}s`;
        
        setTimeout(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, 100);
    });

    // Chart animations
    const charts = document.querySelectorAll('.chart-container');
    charts.forEach((chart, index) => {
        chart.style.opacity = '0';
        chart.style.transform = 'scale(0.95)';
        chart.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        chart.style.transitionDelay = `${(index * 0.1) + 0.3}s`;
        
        setTimeout(() => {
            chart.style.opacity = '1';
            chart.style.transform = 'scale(1)';
        }, 300);
    });

    // Record card animations
    const records = document.querySelectorAll('.record-card');
    records.forEach((record, index) => {
        record.style.opacity = '0';
        record.style.transform = 'translateX(-20px)';
        record.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        record.style.transitionDelay = `${(index * 0.1) + 0.5}s`;
        
        setTimeout(() => {
            record.style.opacity = '1';
            record.style.transform = 'translateX(0)';
        }, 500);
    });

    // Hover effects
    const cards = document.querySelectorAll('.stat-card, .chart-card, .record-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-5px)';
            card.style.boxShadow = '0 20px 40px rgba(15, 23, 42, 0.3)';
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = 'translateY(0)';
            card.style.boxShadow = 'none';
        });
    });
});
