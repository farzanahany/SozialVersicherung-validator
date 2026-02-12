<?php

use Livewire\Component;
use App\Models\Post;


new class extends Component
{
    public $titlet = '';
    public $content = '';
    public function submit()
    {   
        Post::create([
            'title' => $this->titlet,
            'content' => $this->content
        ]);
        $this->redirect('/');
    }
};
?>

<div>
    <form wire:submit="submit">
        <label>
            Title:
            <input type="text" wire:model="titlet">
        </label>

        <button type="submit" >
            Save
        </button>
    </form>
</div>