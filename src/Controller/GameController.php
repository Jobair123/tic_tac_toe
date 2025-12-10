<?php
// src/Controller/GameController.php

namespace App\Controller;

use App\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;

class GameController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/game/{id}', name: 'game')]
    public function index(Game $game, Request $request): Response
    {
        $name = $request->getSession()->get('player_name');
        
        // Initialize version if not set
        if ($game->getVersion() === 0) {
            $game->setVersion(1);
            $game->updateTimestamps();
            $this->entityManager->flush();
        }

        return $this->render('game/index.html.twig', [
            'game' => $game,
            'player_name' => $name,
        ]);
    }

    #[Route('/api/game/{id}/state', name: 'game_state', methods: ['GET'])]
    public function state(Game $game, Request $request): JsonResponse
    {
        $clientVersion = (int) $request->query->get('version', 0);
        $currentVersion = $game->getVersion();
        
        // Create response with cache headers
        $response = new JsonResponse();
        
        // Set cache control to prevent browser caching
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-cache');
        $response->headers->addCacheControlDirective('must-revalidate');
        
        // Check if version is current
        if ($clientVersion >= $currentVersion) {
            return $response->setData([
                'unchanged' => true,
                'version' => $currentVersion,
                'timestamp' => time()
            ]);
        }

        // Get game data
        $data = [
            'board' => $game->getBoard(),
            'turn' => $game->getTurn(),
            'winner' => $game->getWinner(),
            'version' => $currentVersion,
            'last_move_at' => $game->getUpdatedAt() ? $game->getUpdatedAt()->getTimestamp() : time()
        ];

        return $response->setData($data);
    }

    #[Route('/api/game/{id}/move', name: 'game_move', methods: ['POST'])]
    public function move(Game $game, Request $request): JsonResponse
    {
        $pos = (int) $request->request->get('pos');
        $name = $request->get('name');

        // Validate
        if ($game->getWinner()) {
            return $this->json(['error' => 'Game already finished'], 400);
        }

        if ($game->getTurn() !== $name) {
            return $this->json(['error' => 'Not your turn'], 400);
        }

        $board = str_split($game->getBoard());
        if ($board[$pos] !== '-') {
            return $this->json(['error' => 'Position already taken'], 400);
        }
        
        // Make move
        $mark = ($game->getPlayer1() === $name) ? 'X' : 'O';
        $board[$pos] = $mark;
        $game->setBoard(implode($board));
        
        // Increment version
        $game->setVersion($game->getVersion() + 1);
        
        // Check for winner
        $wins = [
            [0,1,2],[3,4,5],[6,7,8],
            [0,3,6],[1,4,7],[2,5,8],
            [0,4,8],[2,4,6]
        ];

        $winner = null;
        foreach ($wins as $w) {
            if ($board[$w[0]] !== '-' &&
                $board[$w[0]] === $board[$w[1]] &&
                $board[$w[1]] === $board[$w[2]]) {
                $winner = $name;
                break;
            }
        }

        if ($winner) {
            $game->setWinner($winner);
        } else {
            // Check for draw
            if (!in_array('-', $board)) {
                $game->setWinner('draw');
            } else {
                // Change turn
                $nextTurn = ($game->getPlayer1() === $name)
                    ? $game->getPlayer2()
                    : $game->getPlayer1();
                $game->setTurn($nextTurn);
            }
        }

        // Update timestamp
        $game->updateTimestamps();
        $this->entityManager->flush();

        return $this->json([
            'board' => $game->getBoard(),
            'turn' => $game->getTurn(),
            'winner' => $game->getWinner(),
            'version' => $game->getVersion(),
            'last_move_at' => $game->getUpdatedAt()->getTimestamp()
        ]);
    }

    /**
     * Lightweight endpoint for quick version checks
     */
    #[Route('/api/game/{id}/ping', name: 'game_ping', methods: ['GET'])]
    public function ping(Game $game): JsonResponse
    {
        return $this->json([
            'version' => $game->getVersion(),
            'has_winner' => (bool) $game->getWinner(),
            'updated_at' => $game->getUpdatedAt() ? $game->getUpdatedAt()->getTimestamp() : 0
        ]);
    }
}