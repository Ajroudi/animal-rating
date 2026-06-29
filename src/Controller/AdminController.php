<?php

namespace App\Controller;

use App\Repository\VoteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'admin_stats')]
    public function index(VoteRepository $voteRepository): Response
    {
        $stats = $voteRepository->getAnimalStatistics();

        return $this->render('admin/index.html.twig', [
            'stats' => $stats,
        ]);
    }
}