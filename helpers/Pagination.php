<?php
// helpers/Pagination.php
class Pagination {
    // Pagination properties
    private int $currentPage;
    private int $perPage;
    private int $totalItems;
    private int $totalPages;
// Constructor
    public function __construct(int $currentPage = 1, int $perPage = 10, int $totalItems = 0) // Initialize pagination
    {
        $this->currentPage = max(1, $currentPage);// Ensure current page is at least 1
        $this->perPage = max(1, $perPage);// Ensure per page is at least 1
        $this->totalItems = max(0, $totalItems);// Ensure total items is not negative
        $this->totalPages = $this->totalItems > 0 ? (int)ceil($this->totalItems / $this->perPage) : 1; // Calculate total pages
    }
// Getters
    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }
// Getters
    public function getPerPage(): int
    {
        return $this->perPage;
    }
// Getters
    public function getTotalPages(): int
    {
        return $this->totalPages;
    }
// Getters
    public function getTotalItems(): int
    {
        return $this->totalItems;
    }
// Calculate offset for database queries
    public function getOffset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }
// Check if there is a next page
    public function hasNextPage(): bool
    {
        return $this->currentPage < $this->totalPages;
    }
// Check if there is a previous page
    public function hasPreviousPage(): bool
    {
        return $this->currentPage > 1;
    }
// Get next page number
    public function getNextPage(): int
    {
        return $this->hasNextPage() ? $this->currentPage + 1 : $this->totalPages;
    }
//  Get previous page number
    public function getPreviousPage(): int
    {
        return $this->hasPreviousPage() ? $this->currentPage - 1 : 1;
    }
// Render pagination HTML
    public function render(array $queryParams = []): string
    {
        // Render pagination even when there's only 1 page so it's visible for testing.
        if ($this->totalPages < 1) {
            return '';
        }
// Start building HTML
        $html = '<nav><ul class="pagination">';

        // Previous button
        if ($this->hasPreviousPage()) {
            $prevUrl = $this->buildUrl($this->getPreviousPage(), $queryParams);
            $html .= '<li class="page-item"><a class="page-link" href="' . $prevUrl . '">Previous</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">Previous</span></li>';
        }

        // Page numbers
        $start = max(1, $this->currentPage - 2);
        $end = min($this->totalPages, $this->currentPage + 2);
// Adjust start and end if near boundaries
        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $this->buildUrl(1, $queryParams) . '">1</a></li>';
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
            // Page links
        for ($i = $start; $i <= $end; $i++) {
            if ($i === $this->currentPage) {
                $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $url = $this->buildUrl($i, $queryParams);
                $html .= '<li class="page-item"><a class="page-link" href="' . $url . '">' . $i . '</a></li>';
            }
        }
// Handle end ellipsis
        if ($end < $this->totalPages) {
            if ($end < $this->totalPages - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            $html .= '<li class="page-item"><a class="page-link" href="' . $this->buildUrl($this->totalPages, $queryParams) . '">' . $this->totalPages . '</a></li>';
        }

        // Next button
        if ($this->hasNextPage()) {
            $nextUrl = $this->buildUrl($this->getNextPage(), $queryParams);
            $html .= '<li class="page-item"><a class="page-link" href="' . $nextUrl . '">Next</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">Next</span></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }
// Build URL with query parameters
    private function buildUrl(int $page, array $queryParams = []): string
    {
        $queryParams['page'] = $page;
        return '?' . http_build_query($queryParams);
    }
// Get pagination info string
    public function getInfo(): string
    {
        $start = $this->getOffset() + 1;
        $end = min($this->currentPage * $this->perPage, $this->totalItems);
        return "Showing $start to $end of {$this->totalItems} results";
    }
}

?>
