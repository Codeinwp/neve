import {
	ArrowRightIcon,
	ArrowUpIcon,
	BookOpenIcon,
	BotMessageSquareIcon,
	BriefcaseIcon,
	BugIcon,
	BuildingIcon,
	CheckIcon,
	CheckCircleIcon,
	ChevronDownIcon,
	CircleAlertIcon,
	CircleCheckIcon,
	CircleFadingArrowUpIcon,
	CircleXIcon,
	ClockIcon,
	CodeIcon,
	CreditCardIcon,
	CrownIcon,
	ExternalLinkIcon,
	FileTextIcon,
	GalleryVerticalIcon,
	GaugeIcon,
	GraduationCapIcon,
	ImageIcon,
	InfoIcon,
	LayoutTemplateIcon,
	LoaderCircleIcon,
	LockIcon,
	MenuIcon,
	MessageCircleQuestionIcon,
	MonitorDownIcon,
	NewspaperIcon,
	PaletteIcon,
	PanelRightDashedIcon,
	PanelTopDashedIcon,
	PanelsTopLeftIcon,
	PinIcon,
	PlugIcon,
	PuzzleIcon,
	RocketIcon,
	RssIcon,
	ScanBarcodeIcon,
	ScrollIcon,
	SettingsIcon,
	ShieldIcon,
	ShoppingCartIcon,
	SmileIcon,
	TagsIcon,
	TextIcon,
	TimerIcon,
	ToggleRightIcon,
	ToyBrickIcon,
	TypeIcon,
	TypeOutlineIcon,
	WallpaperIcon,
	XIcon,
	ZapIcon,
} from 'lucide-react';

/**
 * Hide an icon from assistive technology.
 *
 * Import icons from this file when nearby text or the control already names them.
 *
 * @param {Object} Icon Lucide icon component.
 * @return {function(Object): JSX.Element} Decorative icon.
 */
const decorative = (Icon) => (props) =>
	<Icon aria-hidden="true" focusable="false" {...props} />;

export const ArrowRight = decorative(ArrowRightIcon);
export const LucideArrowUp = decorative(ArrowUpIcon);
export const BookOpen = decorative(BookOpenIcon);
export const LucideBotMessageSquare = decorative(BotMessageSquareIcon);
export const LucideBriefcase = decorative(BriefcaseIcon);
export const Bug = decorative(BugIcon);
export const LucideBuilding = decorative(BuildingIcon);
export const LucideCheck = decorative(CheckIcon);
export const CheckCircle = decorative(CheckCircleIcon);
export const LucideChevronDown = decorative(ChevronDownIcon);
export const LucideCircleAlert = decorative(CircleAlertIcon);
export const LucideCircleCheck = decorative(CircleCheckIcon);
export const CircleFadingArrowUp = decorative(CircleFadingArrowUpIcon);
export const LucideCircleX = decorative(CircleXIcon);
export const Clock = decorative(ClockIcon);
export const LucideCode = decorative(CodeIcon);
export const LucideCreditCard = decorative(CreditCardIcon);
export const Crown = decorative(CrownIcon);
export const LucideExternalLink = decorative(ExternalLinkIcon);
export const LucideFileText = decorative(FileTextIcon);
export const LucideGalleryVertical = decorative(GalleryVerticalIcon);
export const LucideGauge = decorative(GaugeIcon);
export const LucideGraduationCap = decorative(GraduationCapIcon);
export const LucideImage = decorative(ImageIcon);
export const LucideInfo = decorative(InfoIcon);
export const LucideLayoutTemplate = decorative(LayoutTemplateIcon);
export const LoaderCircle = decorative(LoaderCircleIcon);
export const LucideLock = decorative(LockIcon);
export const LucideMenu = decorative(MenuIcon);
export const LucideMessageCircleQuestion = decorative(
	MessageCircleQuestionIcon
);
export const LucideMonitorDown = decorative(MonitorDownIcon);
export const LucideNewspaper = decorative(NewspaperIcon);
export const LucidePalette = decorative(PaletteIcon);
export const LucidePanelRightDashed = decorative(PanelRightDashedIcon);
export const LucidePanelTopDashed = decorative(PanelTopDashedIcon);
export const LucidePanelsTopLeft = decorative(PanelsTopLeftIcon);
export const LucidePin = decorative(PinIcon);
export const LucidePlug = decorative(PlugIcon);
export const LucidePuzzle = decorative(PuzzleIcon);
export const LucideRocket = decorative(RocketIcon);
export const LucideRss = decorative(RssIcon);
export const LucideScanBarcode = decorative(ScanBarcodeIcon);
export const LucideScroll = decorative(ScrollIcon);
export const LucideSettings = decorative(SettingsIcon);
export const LucideShield = decorative(ShieldIcon);
export const LucideShoppingCart = decorative(ShoppingCartIcon);
export const LucideSmile = decorative(SmileIcon);
export const LucideTags = decorative(TagsIcon);
export const LucideText = decorative(TextIcon);
export const LucideTimer = decorative(TimerIcon);
export const LucideToggleRight = decorative(ToggleRightIcon);
export const LucideToyBrick = decorative(ToyBrickIcon);
export const LucideType = decorative(TypeIcon);
export const LucideTypeOutline = decorative(TypeOutlineIcon);
export const LucideWallpaper = decorative(WallpaperIcon);
export const LucideX = decorative(XIcon);
export const LucideZap = decorative(ZapIcon);
