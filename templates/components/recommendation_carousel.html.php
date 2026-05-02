<?php
/**
 * Recommendation carousel component
 * 
 * Usage:
 * include 'templates/components/recommendation_carousel.html.php';
 * 
 * Variables expected:
 * - $recommendations: Array of recommended skills
 * - $title: Title for the carousel (optional)
 * - $carouselId: Unique ID for the carousel (optional, defaults to 'rec-carousel')
 */
?>

<div class="recommendation-carousel" id="<?php echo $carouselId ?? 'rec-carousel'; ?>">
    <?php if (isset($title)): ?>
        <h3 class="carousel-title"><?php echo htmlspecialchars($title); ?></h3>
    <?php endif; ?>
    
    <div class="carousel-container">
        <button class="carousel-nav carousel-nav-prev" onclick="prevSlide('<?php echo $carouselId ?? 'rec-carousel'; ?>')">&#10094;</button>
        
        <div class="carousel-track" id="<?php echo ($carouselId ?? 'rec-carousel') . '-track'; ?>">
            <?php if (!empty($recommendations)): ?>
                <?php foreach ($recommendations as $index => $rec): ?>
                    <div class="carousel-slide" data-index="<?php echo $index; ?>" data-skill-id="<?php echo htmlspecialchars($rec['skill_id']); ?>">
                        <div class="carousel-item">
                            <div class="item-image">
                                <!-- Placeholder for skill image -->
                                <div class="image-placeholder">Skill Image</div>
                            </div>
                            <div class="item-content">
                                <h4 class="skill-name">
                                    <a href="/skill/<?php echo htmlspecialchars($rec['skill_id']); ?>">
                                        <?php echo htmlspecialchars($rec['skill_name']); ?>
                                    </a>
                                </h4>
                                <p class="skill-description"><?php echo htmlspecialchars($rec['description']); ?></p>
                                <div class="skill-meta">
                                    <span class="skill-category"><?php echo htmlspecialchars($rec['category']); ?></span>
                                    <span class="relevance-score">Relevance: <?php echo round($rec['relevance_score'] * 100, 1); ?>%</span>
                                </div>
                                
                                <div class="recommendation-reason">
                                    <small>Because: <?php echo htmlspecialchars($rec['reason']); ?></small>
                                </div>
                                
                                <div class="carousel-actions">
                                    <?php 
                                    // Include the bookmark button component for this skill
                                    $skillId = $rec['skill_id'];
                                    $skillName = $rec['skill_name'];
                                    $isBookmarked = false; // This would be determined based on user's bookmarks
                                    include 'templates/components/bookmark_button.html.php';
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-recommendations-slide">
                    <p>No recommendations available. Try bookmarking some skills!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <button class="carousel-nav carousel-nav-next" onclick="nextSlide('<?php echo $carouselId ?? 'rec-carousel'; ?>')">&#10095;</button>
    </div>
    
    <div class="carousel-indicators" id="<?php echo ($carouselId ?? 'rec-carousel') . '-indicators'; ?>">
        <?php if (!empty($recommendations)): ?>
            <?php for ($i = 0; $i < count($recommendations); $i++): ?>
                <span class="indicator <?php echo $i === 0 ? 'active' : ''; ?>" 
                      data-slide="<?php echo $i; ?>" 
                      onclick="goToSlide('<?php echo $carouselId ?? 'rec-carousel'; ?>', <?php echo $i; ?>)"></span>
            <?php endfor; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Carousel functionality
let currentSlide = 0;
const carouselData = {
    '<?php echo $carouselId ?? 'rec-carousel'; ?>': {
        currentSlide: 0,
        totalSlides: <?php echo count($recommendations ?? []); ?>
    }
};

function nextSlide(carouselId) {
    const carousel = carouselData[carouselId];
    if (!carousel) return;
    
    carousel.currentSlide = (carousel.currentSlide + 1) % carousel.totalSlides;
    updateCarousel(carouselId);
}

function prevSlide(carouselId) {
    const carousel = carouselData[carouselId];
    if (!carousel) return;
    
    carousel.currentSlide = (carousel.currentSlide - 1 + carousel.totalSlides) % carousel.totalSlides;
    updateCarousel(carouselId);
}

function goToSlide(carouselId, slideIndex) {
    const carousel = carouselData[carouselId];
    if (!carousel) return;
    
    carousel.currentSlide = slideIndex;
    updateCarousel(carouselId);
}

function updateCarousel(carouselId) {
    const carousel = carouselData[carouselId];
    if (!carousel) return;
    
    const track = document.getElementById(carouselId + '-track');
    const indicators = document.querySelectorAll(`#${carouselId}-indicators .indicator`);
    
    if (!track) return;
    
    // Update slide position
    const slideWidth = track.querySelector('.carousel-slide')?.offsetWidth || 300;
    track.style.transform = `translateX(-${carousel.currentSlide * slideWidth}px)`;
    
    // Update indicators
    indicators.forEach((indicator, index) => {
        if (index === carousel.currentSlide) {
            indicator.classList.add('active');
        } else {
            indicator.classList.remove('active');
        }
    });
}

// Initialize carousel
document.addEventListener('DOMContentLoaded', function() {
    updateCarousel('<?php echo $carouselId ?? 'rec-carousel'; ?>');
    
    // Add event tracking for carousel items
    const carouselItems = document.querySelectorAll('.carousel-slide');
    
    carouselItems.forEach(item => {
        const skillId = item.getAttribute('data-skill-id');
        
        // Track clicks on carousel items
        item.addEventListener('click', function(event) {
            // Don't track clicks on links or buttons inside the item
            if (event.target.tagName === 'A' || event.target.tagName === 'BUTTON') {
                return;
            }
            
            // Record the click interaction
            if (window.personalizationTracker) {
                window.personalizationTracker.recordInteraction('click_on_recommendation', skillId);
            }
        });
    });
});

// Auto-advance carousel every 10 seconds
setInterval(() => {
    nextSlide('<?php echo $carouselId ?? 'rec-carousel'; ?>');
}, 10000);
</script>

<style>
.recommendation-carousel {
    margin: 20px 0;
    position: relative;
}

.carousel-title {
    margin-bottom: 15px;
    color: #333;
    text-align: center;
}

.carousel-container {
    position: relative;
    overflow: hidden;
    padding: 0 40px;
}

.carousel-track {
    display: flex;
    transition: transform 0.5s ease;
}

.carousel-slide {
    min-width: 300px;
    margin-right: 20px;
}

.no-recommendations-slide {
    text-align: center;
    padding: 40px;
    color: #888;
    font-style: italic;
}

.carousel-item {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 15px;
    background-color: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.item-image {
    margin-bottom: 10px;
}

.image-placeholder {
    width: 100%;
    height: 120px;
    background-color: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    color: #888;
}

.item-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.skill-name {
    margin: 0 0 8px 0;
    font-size: 1.1em;
}

.skill-name a {
    color: #007bff;
    text-decoration: none;
}

.skill-name a:hover {
    text-decoration: underline;
}

.skill-description {
    margin: 0 0 10px 0;
    color: #666;
    flex: 1;
}

.skill-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.9em;
    color: #888;
    margin-bottom: 10px;
}

.recommendation-reason {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px dashed #e0e0e0;
    font-size: 0.85em;
    color: #777;
}

.carousel-actions {
    margin-top: 15px;
    display: flex;
    justify-content: center;
}

.carousel-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0,0,0,0.5);
    color: white;
    border: none;
    font-size: 18px;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
}

.carousel-nav:hover {
    background: rgba(0,0,0,0.7);
}

.carousel-nav-prev {
    left: 0;
}

.carousel-nav-next {
    right: 0;
}

.carousel-indicators {
    display: flex;
    justify-content: center;
    margin-top: 15px;
}

.indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #ccc;
    margin: 0 5px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.indicator.active {
    background: #007bff;
}

/* Responsive design */
@media (max-width: 768px) {
    .carousel-slide {
        min-width: 250px;
    }
    
    .carousel-nav {
        width: 30px;
        height: 30px;
        font-size: 14px;
    }
}
</style>