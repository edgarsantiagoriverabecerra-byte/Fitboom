<?php 


class ErrorViewModel 
{ 
    public ?string $requestId = null; 

    public function __construct(?string $requestId = null) 
    { 
        $this->requestId = $requestId; 
    } 

    
    public function showRequestId(): bool 
    { 
        return !empty($this->requestId); 
    } 
} 