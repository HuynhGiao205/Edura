<footer class="site-footer">
    <div class="container">
        <div class="footer-contact-info">
            <span><i class="fas fa-map-marker-alt"></i> TP. Đà Nẵng</span>
            <span><i class="fas fa-phone-alt"></i> (0236) 3841 323</span>
            <span><i class="fas fa-envelope"></i> support@edura.edu.vn</span>
        </div>
        <div>&copy; <?= date('Y') ?> Edura AI - Hệ thống đánh giá năng lực thông minh.</div>
    </div>
</footer>

<style>
.site-footer {
    background: rgba(15, 23, 42, 0.95);
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding: 20px 0;
    text-align: center;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.9);
    width: 100%;
    margin-top: 30px;
}

.footer-contact-info {
    display: flex;
    justify-content: center;
    gap: 30px;
    margin-bottom: 10px;
    flex-wrap: wrap;
}

.footer-contact-info span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.footer-contact-info i {
    color: #fbbf24;
}

.footer-contact-info span:hover {
    color: #fbbf24;
}

@media (max-width: 576px) {
    .footer-contact-info {
        gap: 10px;
        flex-direction: column;
        align-items: center;
    }
}
</style>
