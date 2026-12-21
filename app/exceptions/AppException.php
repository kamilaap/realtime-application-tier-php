<?php
class AppException extends Exception
{
    protected int $httpCode = 400;
    public function getHttpCode(): int
    {
        return $this->httpCode;
    }
}
class ValidationException extends AppException
{
    protected int $httpCode = 400;
}
class NotFoundException   extends AppException
{
    protected int $httpCode = 404;
}
class ConflictException   extends AppException
{
    protected int $httpCode = 409;
}
