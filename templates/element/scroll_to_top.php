<button type="button" id="scrollTopBtn" class="scroll-top-btn" aria-label="Scroll to top">
    <i class="fa fa-arrow-up" aria-hidden="true"></i>
</button>

<style>
    .scroll-top-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background-color: #555;
        color: white;
        border: none;
        padding: 12px 16px;
        font-size: 18px;
        border-radius: 50%;
        cursor: pointer;
        z-index: 999;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        transition: transform 0.4s ease, opacity 0.4s ease, background-color 0.3s ease;
        opacity: 0;
        transform: translateX(150%);
        pointer-events: none;

    }

    .scroll-top-btn.visible {
        opacity: 1;
        transform: translateX(0);
        pointer-events: auto;
    }

    .scroll-top-btn:hover {
        background-color: #777;
    }
</style>
