<?php
/**
 * Template Name: Calendar页面模板
 */

get_header();
?>

<h1 class="category-title"><?php the_title(); ?></h1>

<div class="calendar-content">
    <?php 
    // 显示页面内容
    the_content();
    
    // 如果有ACF日历字段，则显示日历内容
    if (function_exists('get_field')):
        $calendar_events = (function_exists('get_field') ? get_field('calendar_events') : null);
        
        if ($calendar_events):
    ?>
        <div class="events-timeline">
            <?php foreach ($calendar_events as $event): ?>
                <div class="event-item">
                    <div class="event-date">
                        <?php echo esc_html($event['date']); ?>
                    </div>
                    <div class="event-details">
                        <h3><?php echo esc_html($event['title']); ?></h3>
                        <?php if (!empty($event['description'])): ?>
                            <p><?php echo wp_kses_post($event['description']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($event['location'])): ?>
                            <p class="event-location">
                                <strong>地点：</strong> <?php echo esc_html($event['location']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php 
        else:
            echo '<p class="no-content">暂无日历活动安排。</p>';
        endif;
    endif;
    ?>
</div>

<style>
    /* 日历页面特定样式 */
    .calendar-content {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .events-timeline {
        margin-top: 60px;
    }
    
    .event-item {
        display: flex;
        margin-bottom: 40px;
        position: relative;
    }
    
    .event-item::before {
        content: "";
        position: absolute;
        left: 120px;
        top: 0;
        bottom: -40px;
        width: 1px;
        background: rgba(255, 255, 255, 0.2);
    }
    
    .event-item:last-child::before {
        display: none;
    }
    
    .event-date {
        flex: 0 0 100px;
        font-weight: bold;
        padding-right: 40px;
        text-align: right;
    }
    
    .event-details {
        flex: 1;
        padding-left: 40px;
    }
    
    .event-details h3 {
        margin-top: 0;
        margin-bottom: 15px;
    }
    
    .event-location {
        margin-top: 15px;
        font-style: italic;
    }
    
    @media (max-width: 576px) {
        .event-item {
            flex-direction: column;
        }
        
        .event-item::before {
            left: 10px;
        }
        
        .event-date {
            text-align: left;
            padding-left: 30px;
            margin-bottom: 10px;
        }
        
        .event-details {
            padding-left: 30px;
        }
    }
</style>

<?php get_footer(); 