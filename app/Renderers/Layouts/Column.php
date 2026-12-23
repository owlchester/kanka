<?php

namespace App\Renderers\Layouts;

use Closure;

class Column
{
    protected string $key;

    protected ?string $label;

    protected bool $sortable = true;

    protected ?string $class = null;

    protected string|Closure|null $render = null;

    protected mixed $with = null;

    protected ?Closure $visible = null;

    public function __construct(string $key, ?string $label = null)
    {
        $this->key = $key;
        $this->label = $label;
    }

    public static function make(string $key, ?string $label = null): self
    {
        return new self($key, $label);
    }

    public function sortable(bool $sortable = true): self
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function class(string $class): self
    {
        $this->class = $class;

        return $this;
    }

    public function desktopOnly(): self
    {
        $this->class = trim(($this->class ?? '') . ' ' . Layout::ONLY_DESKTOP);

        return $this;
    }

    public function render(string|Closure $render, mixed $with = null): self
    {
        $this->render = $render;
        if ($with !== null) {
            $this->with = $with;
        }

        return $this;
    }

    public function with(mixed $with): self
    {
        $this->with = $with;

        return $this;
    }

    public function visible(Closure $condition): self
    {
        $this->visible = $condition;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $column = [];

        if ($this->sortable) {
            $column['key'] = $this->key;
        }
        if ($this->label !== null) {
            $column['label'] = $this->label;
        }
        if ($this->class !== null && $this->class !== '') {
            $column['class'] = $this->class;
        }
        if ($this->render !== null) {
            $column['render'] = $this->render;
        }
        if ($this->with !== null) {
            $column['with'] = $this->with;
        }
        if ($this->visible !== null) {
            $column['visible'] = $this->visible;
        }

        return $column;
    }
}
