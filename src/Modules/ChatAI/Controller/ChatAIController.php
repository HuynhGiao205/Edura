
<?php

require_once __DIR__ . '/../Service/HoiDapAIService.php';
require_once __DIR__ . '/../Service/LichSuChatService.php';

class ChatAIController
{
    private HoiDapAIService $hoiDapService;
    private LichSuChatService $lichSuService;

    public function __construct()
    {
        $this->hoiDapService = new HoiDapAIService();
        $this->lichSuService = new LichSuChatService();
    }

    public function hoiDap(
        int $submissionId,
        string $question,
        array $user
    ): array {
        return $this->hoiDapService->hoiDap(
            $submissionId,
            $question,
            $user
        );
    }

    public function layLichSu(
        int $submissionId,
        array $user
    ): array {
        return $this->lichSuService->layLichSu(
            $submissionId,
            $user
        );
    }
}
