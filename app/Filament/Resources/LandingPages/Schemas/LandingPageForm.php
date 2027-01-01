<?php

namespace App\Filament\Resources\LandingPages\Schemas;

use App\Filament\Resources\LandingPages\LandingPageResource;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LandingPageForm
{
    public static function configure(Schema $schema, bool $showGroup = true): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make('Campaign Basics')
                            ->description('Create a focused URL for a Facebook or social media advertisement.')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Internal Campaign Name')
                                    ->helperText('শুধু Admin panel-এ ব্যবহৃত হবে; public landing page-এ দেখানো হবে না।')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                TextInput::make('slug')
                                    ->prefix('/offer/')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                ...($showGroup ? [Select::make('group_id')
                                    ->label('Landing Page Group')
                                    ->relationship('group', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        TextInput::make('name')->required()->maxLength(255)->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                                        TextInput::make('slug')->required()->maxLength(255)->unique(table: 'landing_page_groups'),
                                    ])
                                    ->required()
                                    ->helperText('Group related landing pages for easier campaign management.')] : []),
                                TextInput::make('header_title')
                                    ->label('Header Title')
                                    ->helperText('Landing page-এর সবুজ header bar-এ এই title দেখাবে।')
                                    ->placeholder('Top Title')
                                    ->required()
                                    ->maxLength(255),
                                Select::make('products')
                                    ->relationship('products', 'name', modifyQueryUsing: fn ($query) => $query->where('status', 'published'))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Product Description')
                            ->columns(2)
                            ->schema([
                                Textarea::make('subheadline')
                                    ->label('Short Description')
                                    ->rows(3)
                                    ->maxLength(600)
                                    ->columnSpanFull(),
                                RichEditor::make('offer_body')->columnSpanFull(),
                                TextInput::make('trust_title')
                                    ->placeholder('হাজারো সন্তুষ্ট গ্রাহকের পছন্দ')
                                    ->maxLength(255),
                                TextInput::make('video_url')
                                    ->label('YouTube Video URL')
                                    ->url()
                                    ->maxLength(255),
                            ]),

                        Section::make('Frequently Asked Questions')
                            ->schema([
                                Repeater::make('faqs')
                                    ->schema([
                                        TextInput::make('question')->required()->maxLength(255),
                                        Textarea::make('answer')->required()->rows(3)->maxLength(800),
                                    ])
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->collapsible(),
                            ]),
                    ])->columnSpan(1),

                    Group::make([
                        Section::make('Publishing')
                            ->schema([
                                Select::make('status')
                                    ->label('Status')
                                    ->options(['published' => 'Published', 'draft' => 'Draft'])
                                    ->default('draft')
                                    ->helperText('Published দিয়ে Save করলে page সঙ্গে সঙ্গে live হবে; Draft দিলে public হবে না।')
                                    ->required(),
                                Actions::make([
                                    Action::make('create')
                                        ->label('Save changes')
                                        ->submit('create')
                                        ->visible(fn (string $operation): bool => $operation === 'create'),
                                    Action::make('save')
                                        ->label('Save changes')
                                        ->submit('save')
                                        ->visible(fn (string $operation): bool => $operation === 'edit'),
                                    Action::make('cancel')
                                        ->label('Cancel')
                                        ->url(fn (): string => LandingPageResource::getUrl('index'))
                                        ->color('gray'),
                                ])->fullWidth(),
                            ]),

                        Section::make('Hero & Primary CTA')
                            ->columns(2)
                            ->schema([
                                TextInput::make('hero_badge')->placeholder('আজকের বিশেষ অফার')->maxLength(255),
                                ColorPicker::make('theme_color')->default('#f97316')->required(),
                                TextInput::make('headline')->required()->maxLength(255)->columnSpanFull(),
                                TextInput::make('cta_text')->default('এখনই অর্ডার করুন')->required()->maxLength(80),
                                DateTimePicker::make('countdown_ends_at')->label('Offer Countdown Ends'),
                            ]),

                        Section::make('Product Images')
                            ->columns(2)
                            ->schema([
                                FileUpload::make('hero_image')
                                    ->label('Featured Image')
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('landing-pages/heroes')
                                    ->visibility('public')
                                    ->imagePreviewHeight('220')
                                    ->panelLayout('integrated'),
                                FileUpload::make('gallery_images')
                                    ->label('Product Photo Gallery')
                                    ->multiple()
                                    ->maxFiles(4)
                                    ->reorderable()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('landing-pages/gallery')
                                    ->visibility('public')
                                    ->imagePreviewHeight('110')
                                    ->panelLayout('grid'),
                            ]),

                        Section::make('Social Proof')
                            ->columns(1)
                            ->schema([
                                FileUpload::make('review_images')
                                    ->label('Customer Review Screenshots')
                                    ->multiple()
                                    ->reorderable()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('landing-pages/reviews')
                                    ->visibility('public')
                                    ->imagePreviewHeight('160')
                                    ->panelLayout('grid'),
                                Repeater::make('reviews')
                                    ->schema([
                                        TextInput::make('name')->required()->maxLength(100),
                                        Select::make('rating')->options([5 => '5 Stars', 4 => '4 Stars', 3 => '3 Stars'])->default(5)->required(),
                                        Textarea::make('quote')->required()->rows(3)->maxLength(500)->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->collapsible(),
                            ]),
                    ])->columnSpan(1),
                ]),
        ]);
    }
}
